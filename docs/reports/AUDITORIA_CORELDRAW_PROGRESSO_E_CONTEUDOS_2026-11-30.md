# Auditoria Técnica & Soluções Canônicas — Curso CorelDRAW (`curso_id: 4`)

**Data:** 2026-11-30  
**Repositório Canônico Local:** `C:\Users\Elias Gomes\Documents\Elias - 2026\cursosdecodar-2026-11-27`  
**Produção:** `https://www.cursosdecodar.com.br/` (`hostinger-codar`: `ssh -p 65002 u137675042@31.170.167.21`)

---

## 1. Arquitetura de Progresso do LMS (Resumo Rápido para Futuros Agentes)

- **View do player do aluno:** `resources/views/pages/aluno_cursos/show.blade.php`
  - Expõe `window.__COURSE_ID__` e `window.__COURSE_CONTENTS__` para o JS.
  - Carrega `public/pages/aluno_curso_conteudo/script.js` com query string de cache-busting (`?v=20261130a`).
- **Controller:** `app/Http/Controllers/CursoController.php`
  - Mapeia `conteudos.arquivo` para `/storage/<arquivo>`.
  - Endpoint de progresso: `POST /aluno/conteudos/{id}/progress` (payload `{ progress: 0..100 }`).
  - XP no LMS: cada item concluído contribui com até `10 XP` proporcionais ao progresso (`Math.round((progress / 100) * 10)`).
- **Armazenamento na Hostinger (`public/storage`):**
  - **ATENÇÃO:** `public/storage` na Hostinger é um **diretório real** (não é symlink para `storage/app/public`). Todo PDF, matriz, checklist ou MP3 gerado em `storage/app/public/...` **deve** ser espelhado em `public/storage/...`.

---

## 2. Erros Diagnosticados e Soluções Aplicadas

### Erro A — Vídeos do YouTube ficavam travados em `0%` no menu esquerdo (CorelDRAW)
- **Causa raiz:** Em `public/pages/aluno_curso_conteudo/script.js`, a função `attachVideoProgress(button)` procurava apenas um elemento HTML5 `<video>` (`preview.querySelector('video')`) para ouvir `timeupdate`. Vídeos incorporados via `<iframe>` (YouTube / Google Drive) nunca disparavam `timeupdate`, mantendo o progresso em `0%`.
- **Solução (exclusiva para `curso_id === 4` — CorelDRAW):**
  - Adicionado `window.__COURSE_ID__ = {{ (int) $curso->id }};` em `resources/views/pages/aluno_cursos/show.blade.php`.
  - Em `selectItem(button)` de `public/pages/aluno_curso_conteudo/script.js`, quando `Number(window.__COURSE_ID__) === 4` e `type === 'video'`, o clique no item de vídeo marca imediatamente `100%` (`setProgressValue(button, 100)` + `sendProgressIfNeeded(data.id, 100)`), atualizando o módulo, o progresso geral e os `+10 XP`. Os demais cursos (como PHP) mantêm o comportamento original.

### Erro B — Arena concluída (`150 XP`, `1/32 ⭐`) não atualizava `100%` no menu esquerdo do LMS
- **Causa raiz:**
  1. `arena-corel.js` só enviava `window.parent.postMessage({ type: 'arena-corel-complete', ... })` no instante exato da primeira conclusão (`if (justCompletedModule)`). Se o aluno reabrisse uma Arena já concluída em outra aba ou após recarregar a página, o evento não era reenviado.
  2. Em `script.js`, o listener `arena-corel-complete` chamava `recalcModuleProgress(...)`, mas **não** chamava `recalcOverall()`, nem buscava o item `Arena XX` pelo número do módulo quando `activeButton` não correspondia.
- **Solução:**
  - `public/arena-corel/arena-corel.js`: passou a emitir `arena-corel-sync` ao carregar (com todos os `completed_modules` já salvos) e `arena-corel-complete` sempre que `allDone` for verdadeiro.
  - `public/pages/aluno_curso_conteudo/script.js`: adicionada a função `markArenaModuleCompleted(moduloNum)` tratando tanto `arena-corel-complete` quanto `arena-corel-sync`, localizando o botão `Arena XX` correspondente na barra lateral, marcando `100%`, salvando via `updateProgress(..., 100)` e recalculando `recalcModuleProgress()` + `recalcOverall()`.
  - Cache-busting atualizado em `public/arena-corel/index.php` (`?v=20261130a`) e `show.blade.php` (`?v=20261130a`).

---

## 3. Expansão de Conteúdo do Curso CorelDRAW (`scripts/seed_coreldraw_course.php`)

1. **Cards de Memorização (`>= 10` por módulo):**
   - Expandido de 5 para **10 cards por módulo** em todos os 32 módulos (**320 cards** no total, validados em `scripts/seed_coreldraw_course.php`).
2. **Aula Escrita Ilustrada (PDF com `>= 50` linhas e diagramas vetoriais):**
   - Gerados 32 arquivos `aula-escrita-01.pdf` .. `aula-escrita-32.pdf` em `storage/app/public/cursos/coreldraw/` e `public/storage/cursos/coreldraw/`, contendo introdução, roteiro das vídeo-aulas, passo a passo no CorelDRAW, diagrama vetorial didático em ReportLab, glossário completo com os 10 cards e checklist de conclusão.
   - Adicionado novo item de menu `Aula Escrita Ilustrada · <Tema>` em cada módulo.
3. **Áudio Aula em Podcast / Audiobook (MP3 PT-BR):**
   - Gerados 32 arquivos `audio-01.mp3` .. `audio-32.mp3` via `edge-tts` (`pt-BR-AntonioNeural`), resumindo fielmente os objetivos, vídeo-aulas, atalhos e dica de designer de cada módulo.
   - Adicionado novo item de menu `Áudio Aula XX · Resumo em Podcast (MP3)` (`tipo = 'arquivo'`) com player HTML5 `<audio controls>` e botão de download em `public/pages/aluno_curso_conteudo/script.js`.

---

## 4. Pendência de Deploy & Verificação em Produção

- **Status:** Alterações locais finalizadas, validadas com `php -l` (`seed_coreldraw_course.php` e `public/arena-corel/index.php` sem erros) e empacotadas.
- **Bloqueio observado:** O acesso SSH/SCP para `31.170.167.21:65002` passou a retornar `Connection timed out` (`TcpTestSucceeded: False`), impedindo o envio dos novos arquivos à Hostinger, a execução remota de `php scripts/seed_coreldraw_course.php` e os testes E2E com aluno e aluno-canário em produção.
- **Próxima ação após restabelecer SSH/deploy:**
  1. Enviar `deploy_corel_v2.tar.gz` (ou puxar de `main` e copiar `storage/app/public/cursos/coreldraw/*` para `public/storage/cursos/coreldraw/*`).
  2. Rodar `php artisan view:clear` e `php scripts/seed_coreldraw_course.php`.
  3. Executar teste E2E completo como aluno (`usertesteai@codar.local`) e segundo teste canário módulo a módulo.
