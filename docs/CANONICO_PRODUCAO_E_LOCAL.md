# Documento Canônico — Produção e Pasta Local (`cursosdecodar.com.br`)

> **Leia isto primeiro (para qualquer agente ou desenvolvedor):** este arquivo é a fonte única da verdade para localizar rapidamente o projeto em produção, o repositório GitHub e a pasta local mais atualizada.

## 1. Resumo Canônico Atual

| Item | Valor Canônico |
| :--- | :--- |
| **Site em produção** | `https://www.cursosdecodar.com.br/` |
| **Stack** | Laravel 12 (`laravel/framework ^12.0`, Fortify, Breeze) |
| **Servidor SSH** | `hostinger-codar` (`ssh -p 65002 u137675042@31.170.167.21`) |
| **Diretório remoto** | `/home/u137675042/domains/cursosdecodar.com.br/public_html` |
| **Repositório GitHub** | `https://github.com/eliasgdeveloper/lms-plataforma-aulas.git` (branch `main`) |
| **Pasta local mais atualizada (HOJE)** | `C:\Users\Elias Gomes\Documents\Elias - 2026\cursosdecodar-2026-11-27` |
| **Última sincronização com produção** | `2026-11-27` |

> **Nota de rede:** caso `git@github.com` (porta 22) dê timeout na rede local, utilize o remote HTTPS (`https://github.com/eliasgdeveloper/lms-plataforma-aulas.git`).

---

## 2. Histórico da Pasta Local Mais Atualizada

Sempre que uma nova pasta local datada for criada/sincronizada em outro dia, atualize o campo **Pasta local mais atualizada (HOJE)** acima e registre aqui antes de fazer push:

| Data | Pasta Local | Origem / Observação |
| :--- | :--- | :--- |
| `2026-11-27` | `C:\Users\Elias Gomes\Documents\Elias - 2026\cursosdecodar-2026-11-27` | Snapshot limpo sincronizado de `/home/u137675042/domains/cursosdecodar.com.br/public_html` sobre `origin/main` (`02713d7`). |

---

## 3. Pastas Locais Antigas (NÃO confundir com produção)

- `C:\Users\Elias Gomes\Documents\Elias - 2026\Curso de Codar - Projeto de Elias Gomes` — Projeto legado em **PHP puro** (`index.php`, `bemvindo.php`, `auth/`). **Não** corresponde ao site Laravel atual em `cursosdecodar.com.br`.
- `C:\Users\Elias Gomes\Documents\Elias - 2026\lms-projeto` — Cópia local antiga (fev/2026), desatualizada em relação à produção e a `origin/main`.

---

## 4. Arquivos de Produção Não Versionados

Os itens abaixo existem apenas no servidor (ou são gerados em runtime) e não devem ser enviados ao Git:

- `.env` / `.env.production` (credenciais reais de produção)
- `vendor/` e `node_modules/`
- `database/database.sqlite`
- `storage/logs/*`, `storage/framework/cache/*`, `storage/framework/sessions/*`, `storage/framework/views/*`
- `public/build/` e `public/storage/`
- `public/arena-php/desafio/data/progress_*.json` (progresso de alunos em runtime)
