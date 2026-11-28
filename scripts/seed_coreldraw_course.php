<?php
/**
 * Cria/atualiza de forma idempotente o curso completo de CorelDRAW & Design Gráfico (2021-2024 PT-BR):
 * - 14 módulos temáticos em ordem pedagógica (34h a 44h estimadas)
 * - Resumo da missão (texto com dicas de CorelDRAW + Design Gráfico)
 * - Vídeos (aulas originais do Prof. Elias + vídeos oficiais CorelDRAW/Corel Discovery Center/neutros com créditos)
 * - Guia em PDF (modulo-01.pdf a modulo-14.pdf) + Matriz Curricular atualizada
 * - Cards flip (10 cards por módulo + memo)
 * - Referência oficial (link) + remove.bg no Módulo 9 (Remoção de Fundo)
 * - Arena Interativa CorelDRAW (/arena-corel/index.php?modulo=N) em TODOS os 14 módulos
 * - Quiz (10 questões: mcq, input, match) por módulo
 * - Provas (30 questões, anti-cola, 30 min, 1 tentativa) nos módulos-chave 1, 3, 5, 7, 9, 11 e 14
 * - XP gamificado automático (10 XP por item concluído no LMS + XP/estrelas/carinhas na Arena)
 */
require dirname(__DIR__) . '/vendor/autoload.php';
$app = require_once dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

function q_mcq(string $q, array $options, int $answer): array
{
    return ['q' => $q, 'type' => 'mcq', 'options' => $options, 'answer' => $answer];
}

function q_input(string $q, string $answerText, ?string $note = null): array
{
    $row = ['q' => $q, 'type' => 'input', 'answer_text' => $answerText];
    if ($note) {
        $row['note'] = $note;
    }
    return $row;
}

function q_match(string $q, array $pairs): array
{
    return ['q' => $q, 'type' => 'match', 'pairs' => $pairs];
}

function flip(string $front, string $back, string $kind): array
{
    return ['front' => $front, 'back' => $back, 'kind' => $kind];
}

function quizPack(string $titulo, array $questions, string $success): array
{
    return [
        'titulo' => $titulo,
        'pass_score' => 70,
        'max_attempts' => 3,
        'mode' => 'quiz',
        'success_message' => $success,
        'questions' => $questions,
    ];
}

function provaPack(string $titulo, array $questions, string $intro, string $success): array
{
    return [
        'titulo' => $titulo,
        'pass_score' => 70,
        'max_attempts' => 1,
        'time_limit_sec' => 1800,
        'mode' => 'prova',
        'leave_warning' => true,
        'anti_cheat' => true,
        'camera_sim' => true,
        'intro' => $intro,
        'success_message' => $success,
        'questions' => $questions,
    ];
}

function vid(string $titulo, string $url, string $desc): array
{
    return ['titulo' => $titulo, 'url' => $url, 'desc' => $desc];
}

function upsertAula(int $cursoId, int $ordem, string $titulo, string $descricao): int
{
    $existing = DB::table('aulas')
        ->where('curso_id', $cursoId)
        ->where('ordem', $ordem)
        ->first();

    $payload = [
        'curso_id' => $cursoId,
        'titulo' => $titulo,
        'descricao' => $descricao,
        'ordem' => $ordem,
        'is_hidden' => 0,
        'updated_at' => now(),
    ];

    if ($existing) {
        DB::table('aulas')->where('id', $existing->id)->update($payload);
        return (int) $existing->id;
    }

    $payload['created_at'] = now();
    return (int) DB::table('aulas')->insertGetId($payload);
}

function upsertConteudo(int $aulaId, string $titulo, string $tipo, ?string $url, ?string $arquivo, string $descricao, int $ordem, int $allowDownload = 0): int
{
    $existing = DB::table('conteudos')
        ->where('aula_id', $aulaId)
        ->where('titulo', $titulo)
        ->first();

    $payload = [
        'aula_id' => $aulaId,
        'titulo' => $titulo,
        'descricao' => $descricao,
        'tipo' => $tipo,
        'url' => $url,
        'arquivo' => $arquivo,
        'ordem' => $ordem,
        'is_hidden' => 0,
        'updated_at' => now(),
    ];
    if (Schema::hasColumn('conteudos', 'allow_download_student')) {
        $payload['allow_download_student'] = $allowDownload;
    }
    if (Schema::hasColumn('conteudos', 'allow_download_professor')) {
        $payload['allow_download_professor'] = 1;
    }

    if ($existing) {
        DB::table('conteudos')->where('id', $existing->id)->update($payload);
        return (int) $existing->id;
    }

    $payload['created_at'] = now();
    return (int) DB::table('conteudos')->insertGetId($payload);
}

$MEMO = 'Também serve como memorização: tente acertar na sua memória ou pensamento o que representa esta ferramenta, conceito de design ou atalho no CorelDRAW antes de virar. Ao virar, veja se você acertou ou errou.';

// 1. Upsert Curso
$courseTitle = 'CorelDRAW em Missão — Do Zero à Vetorização';
$existingCourse = DB::table('cursos')->where('titulo', $courseTitle)->first();
$coursePayload = [
    'titulo' => $courseTitle,
    'descricao' => 'Curso completo de CorelDRAW Graphics Suite (2021–2026 PT-BR) e Design Gráfico em 14 módulos (48h a 58h). Inclui vídeo-aulas em Português do Brasil (Prof. Elias Gomes, CorelDRAW Oficial e Coisas de Designer), guias em PDF, cards de memorização, 14 Arenas interativas com XP/estrelas/carinhas, remoção de fundo (CorelDRAW + remove.bg), vetorização, identidade visual, quizzes e provas.',
    'categoria' => 'Design Grafico',
    'duracao_horas_min' => 48,
    'duracao_horas_max' => 58,
    'nivel_trilha' => 'trilha_completa',
    'capa_path' => 'cursos/capas/coreldraw-em-missao.svg',
    'matriz_path' => 'cursos/matrizes/curso-corel-matriz.pdf',
    'checklist_path' => 'cursos/checklists/curso-corel-checklist.pdf',
    'professor_id' => 12,
    'status' => 'ativo',
    'updated_at' => now(),
];

if ($existingCourse) {
    DB::table('cursos')->where('id', $existingCourse->id)->update($coursePayload);
    $cursoId = (int) $existingCourse->id;
} else {
    $coursePayload['created_at'] = now();
    $cursoId = (int) DB::table('cursos')->insertGetId($coursePayload);
}

// Matricular alunos ativos + usuário canário de testes
$enrollEmails = ['usertesteai@codar.local', 'aluno@example.com', 'leandro@codar.local'];
$enrollIds = [3, 11, 13];
foreach ($enrollEmails as $em) {
    $uid = DB::table('users')->where('email', $em)->value('id');
    if ($uid) {
        $enrollIds[] = (int) $uid;
    }
}
foreach (array_values(array_unique($enrollIds)) as $alunoId) {
    if (DB::table('users')->where('id', $alunoId)->exists()) {
        $hasMat = DB::table('matriculas')->where('aluno_id', $alunoId)->where('curso_id', $cursoId)->exists();
        if (!$hasMat) {
            DB::table('matriculas')->insert([
                'aluno_id' => $alunoId,
                'curso_id' => $cursoId,
                'status' => 'ativo',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}

$PROVA_INTRO = "Prova objetiva do módulo.\n1 tentativa · 30 minutos · mínimo 70%.\nNão saia da página. Anti-fraude ativo (cópia, cola e troca de aba são monitoradas).\nIsto protege o seu aprendizado — como em processo seletivo real.";

function buildProva30(array $specific, array $corelBank): array
{
    $all = array_merge($specific, $corelBank);
    return array_slice($all, 0, 30);
}

$corelGeneralBank = [
    q_mcq('No CorelDRAW (2021–2024 PT-BR), qual a principal vantagem de um desenho vetorial sobre um bitmap?', ['Ocupa mais RAM', 'Pode ser ampliado infinitamente sem perder nitidez', 'Só funciona em 72 dpi', 'Não aceita cores'], 1),
    q_mcq('Qual tecla enquadra todos os objetos do desenho na tela?', ['F2', 'F4', 'F8', 'F12'], 1),
    q_mcq('Para aplicar cor de CONTORNO clicando na paleta de cores, usamos:', ['Botão esquerdo do mouse', 'Botão direito do mouse', 'Duplo clique com o botão do meio', 'Alt + Enter'], 1),
    q_mcq('Para aplicar cor de PREENCHIMENTO clicando na paleta de cores, usamos:', ['Botão esquerdo do mouse', 'Botão direito do mouse', 'Ctrl + clique direito', 'Scroll'], 0),
    q_mcq('Para remover o preenchimento ou contorno na paleta de cores, clicamos no ícone:', ['Lixeira', 'X (Sem cor) no topo da paleta', 'Estrela', 'Lupa'], 1),
    q_mcq('Qual atalho importa uma imagem bitmap para dentro do documento?', ['Ctrl+E', 'Ctrl+I', 'Ctrl+Q', 'Ctrl+D'], 1),
    q_mcq('Qual atalho duplica o objeto selecionado?', ['Ctrl+D', 'Ctrl+B', 'Ctrl+K', 'Ctrl+G'], 0),
    q_mcq('Qual atalho ativa a Ferramenta Forma para editar nós?', ['F4', 'F6', 'F8', 'F10'], 3),
    q_mcq('Qual tecla cria um círculo perfeito ao arrastar com a Ferramenta Elipse?', ['Alt', 'Ctrl', 'Tab', 'Esc'], 1),
    q_mcq('Para enviar um objeto selecionado um nível para trás na ordem de camadas:', ['Ctrl+PageDown', 'Ctrl+PageUp', 'Shift+Delete', 'Alt+F4'], 0),
    q_mcq('Para bloquear uma imagem de referência e evitar que ela se mova:', ['Botão direito > Bloquear', 'Menu Texto > Bloquear', 'F4', 'Ctrl+I'], 0),
    q_mcq('Qual ferramenta desenha linhas e curvas ponto a ponto com alta precisão?', ['Borracha', 'Bézier', 'Conta-gotas', 'Zoom'], 1),
    q_mcq('Na Ferramenta Forma (F10), dar duplo clique em um nó existente:', ['Exclui o nó', 'Duplica o documento', 'Exporta PDF', 'Muda para RGB'], 0),
    q_mcq('Na Ferramenta Forma (F10), dar duplo clique sobre uma linha/segmento:', ['Adiciona um novo nó', 'Apaga o objeto inteiro', 'Abre o PowerTRACE', 'Salva o arquivo'], 0),
    q_mcq('Qual operação booleana usa um objeto sobreposto como "faca" para recortar outro?', ['Soldar', 'Aparar (Trim)', 'Agrupar', 'Bloquear'], 1),
    q_mcq('Qual operação une vários objetos selecionados em uma única forma contínua?', ['Soldar (Weld)', 'Aparar', 'Desagrupar', 'Bloquear'], 0),
    q_mcq('Qual operação cria um novo objeto apenas com a área comum entre dois objetos?', ['Soldar', 'Intersecção (Intersect)', 'Faca', 'Texto'], 1),
    q_mcq('Qual atalho converte formas geométricas ou textos em curvas editáveis?', ['Ctrl+Q', 'Ctrl+E', 'Ctrl+I', 'Ctrl+Z'], 0),
    q_mcq('Qual atalho centraliza o objeto selecionado exatamente no centro da página?', ['C', 'P', 'X', 'M'], 1),
    q_mcq('Qual atalho agrupa objetos selecionados?', ['Ctrl+G', 'Ctrl+U', 'Ctrl+K', 'Ctrl+L'], 0),
    q_mcq('Qual atalho desagrupa um grupo de objetos?', ['Ctrl+U', 'Ctrl+G', 'Ctrl+Q', 'Ctrl+P'], 0),
    q_mcq('Para alinhar dois objetos pelo centro horizontal e vertical usamos:', ['C e E', 'F2 e F4', 'Q e W', '1 e 2'], 0),
    q_mcq('Qual ferramenta permite capturar a cor exata de uma foto ou objeto?', ['Conta-gotas', 'Mão livre', 'Espiral', 'Tabela'], 0),
    q_mcq('Qual ferramenta aplica texto artístico ou texto de parágrafo?', ['F6', 'F7', 'F8', 'F10'], 2),
    q_mcq('Qual recurso encaixa uma foto ou desenho dentro de um recipiente vetorial mantendo-o editável?', ['PowerClip', 'PowerTRACE', 'Soldar', 'Sangria'], 0),
    q_mcq('Qual padrão de cores é obrigatório para impressão em gráfica?', ['RGB', 'CMYK', 'HEX', 'PNG'], 1),
    q_mcq('Qual padrão de cores é usado para telas, sites e redes sociais?', ['CMYK', 'RGB', 'Pantone Coated apenas', 'PDF/X'], 1),
    q_mcq('Qual atalho abre a janela Exportar (PNG, JPG, SVG)?', ['Ctrl+E', 'Ctrl+I', 'Ctrl+O', 'Ctrl+S'], 0),
    q_mcq('Qual formato vetorial aberto nativo salva todo o projeto editável do CorelDRAW?', ['.cdr', '.jpg', '.bmp', '.mp4'], 0),
    q_mcq('Por que devemos converter textos em curvas (Ctrl+Q) antes de fechar um arquivo para gráfica?', ['Para evitar substituição de fonte se a gráfica não tiver a fonte instalada', 'Para diminuir a resolução para 10 dpi', 'Para apagar as cores', 'Para transformar o vetor em MP3'], 0),
];

$REF_COREL = 'https://product.corel.com/help/CorelDRAW/540223850/Main/PT-BR/Documentation/wwhelp/wwhimpl/js/html/wwhelp.htm';

$modulesData = [
    // MÓDULO 1
    [
        'ordem' => 1,
        'titulo' => '01 · [Basico] Apresentação, Interface, Workspace e Vetor vs. Bitmap',
        'desc' => 'Visão geral do CorelDRAW 2021–2024 PT-BR, interface, barras e diferença entre vetor e bitmap.',
        'resumo' => "Missão 1 — Apresentação, Interface e Visão Geral do CorelDRAW\n\nBem-vindo(a) à trilha completa de CorelDRAW & Design Gráfico! Nesta missão conhecemos o ambiente CorelDRAW Graphics Suite (2021–2024 PT-BR), diferenciamos gráficos vetoriais de bitmaps e configuramos a área de trabalho para trabalhar com agilidade.\n\nDica de Design: Vetores são perfeitos para logotipos, ícones e tipografia porque mantêm nitidez infinita em qualquer escala.\n\nChecklist:\n[ ] Assistir à Aula 1 do Prof. Elias e aos vídeos complementares oficiais\n[ ] Ler o Guia PDF do Módulo 01\n[ ] Praticar os 10 Cards Flip de interface e atalhos\n[ ] Concluir a Arena 01 (Vetor vs Bitmap) e a Prova do Módulo 1",
        'videos' => [
            vid('Vídeo Principal · Aula 01: Apresentação e Interface (Prof. Elias)', 'https://www.youtube.com/embed/cwAiXvqFuxw', 'Aula 01 do Prof. Elias Gomes apresentando a interface e primeiros passos no CorelDRAW.'),
            vid('Vídeo Complementar · Tutorial Completo CorelDRAW 2021 (90 min) — Créditos: CorelDRAW', 'https://www.youtube.com/embed/kSQe1fEf4gU', 'Masterclass oficial do canal CorelDRAW cobrindo ferramentas essenciais e fluxo completo.'),
            vid('Vídeo Complementar · Visão Geral em Português — Créditos: CorelDRAW', 'https://www.youtube.com/embed/tAJJf5jvuBo', 'Apresentação oficial da suíte CorelDRAW em Português.'),
            vid('Vídeo Complementar · Vetor vs Bitmap na Prática — Créditos: CorelDRAW', 'https://www.youtube.com/embed/yS_6E2s5bho', 'Explicação oficial sobre a diferença entre gráficos vetoriais e raster/bitmap.'),
            vid('Vídeo PT-BR · Curso Grátis de CorelDRAW (Aula 1 — Introdução e .CDR) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/8YI51oCgnA8', 'Aula introdutória em Português do Brasil sobre o CorelDRAW, extensão .cdr, suíte e requisitos.'),
            vid('Vídeo PT-BR · CorelDRAW Graphics Suite do Zero: Guia para Iniciantes — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/7WxyeWDZhG0', 'Guia atualizado em Português do Brasil cobrindo interface, página e primeiros passos.'),
            vid('Vídeo PT-BR · Conhecendo a Interface e Workspace do CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/qjrX2YKNGJI', 'Tour em Português do Brasil pela interface, barras, painéis e área de trabalho.'),
            vid('Vídeo PT-BR · O que é um Vetor no CorelDRAW (Vetor vs. Bitmap) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/s5XJoZlTbvM', 'Explicação em Português do Brasil sobre imagens vetoriais versus bitmap no CorelDRAW.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('Gráfico Vetorial', 'Desenho baseado em fórmulas matemáticas (nós e curvas). Pode ser ampliado infinitamente sem perder nitidez.', 'Conceito'),
            flip('Bitmap (Raster)', 'Imagem composta por pixels (JPG, PNG). Perde qualidade e serrilha ao ampliar muito.', 'Conceito'),
            flip('Barra de Propriedades', 'Barra dinâmica abaixo da Barra Padrão que muda conforme a ferramenta ou objeto selecionado.', 'Interface'),
            flip('Caixa de Ferramentas', 'Barra vertical à esquerda com Seleção, Forma, Zoom, Bézier, Retângulo, Elipse e Texto.', 'Interface'),
            flip('Paleta de Cores', 'Barra de amostras à direita: clique esquerdo = preenchimento; clique direito = contorno.', 'Interface'),
            flip('F4', 'Enquadra todos os objetos do documento na tela.', 'Atalho'),
            flip('F2 / F3', 'F2 ativa o Zoom pontual; F3 reduz o zoom.', 'Atalho'),
            flip('Barra de Status', 'Exibe na parte inferior as dimensões, tipo de objeto, cor de preenchimento e contorno.', 'Interface'),
            flip('Arquivo .CDR', 'Formato nativo editável do CorelDRAW que preserva nós, camadas e textos.', 'Arquivo'),
            flip('X na Paleta de Cores', 'Remove o preenchimento (clique esquerdo) ou contorno (clique direito) do objeto selecionado.', 'Atalho visual'),
        ],
        'quiz' => quizPack('Quiz · Interface e Vetor vs Bitmap', [
            q_mcq('Qual a principal característica de um objeto vetorial criado no CorelDRAW?', ['Perde nitidez ao ampliar', 'Mantém nitidez infinita em qualquer tamanho', 'É formado apenas por pixels', 'Só abre no Bloco de Notas'], 1),
            q_input('Qual tecla enquadra todos os objetos do documento na tela?', 'F4'),
            q_mcq('Onde ficam as opções dinâmicas da ferramenta ou objeto selecionado no momento?', ['Barra de Propriedades', 'Barra de Rolagem', 'Lixeira', 'Relógio do Windows'], 0),
            q_mcq('Qual botão do mouse aplica cor de CONTORNO na paleta de cores?', ['Esquerdo', 'Direito', 'Scroll', 'Nenhum'], 1),
            q_mcq('Qual botão do mouse aplica cor de PREENCHIMENTO na paleta de cores?', ['Esquerdo', 'Direito', 'Scroll', 'Shift + Direito'], 0),
            q_match('Associe cada elemento da interface do CorelDRAW à sua função.', [
                ['Caixa de Ferramentas', 'Seleção, Bézier, Retângulo, Elipse e Texto'],
                ['Barra de Propriedades', 'Opções dinâmicas do objeto selecionado'],
                ['Paleta de Cores', 'Amostras de preenchimento e contorno'],
                ['Barra de Status', 'Resumo de posição, tamanho e cores do objeto'],
            ]),
            q_mcq('Para remover completamente a cor de contorno de um objeto pela paleta, clicamos com o botão direito em:', ['No X (Sem cor) no topo da paleta', 'No Preto', 'No Branco', 'No Menu Ajuda'], 0),
            q_input('Qual a extensão padrão dos arquivos editáveis do CorelDRAW?', '.cdr', 'Pode responder .cdr ou cdr'),
            q_mcq('Qual tecla ativa rapidamente a lupa de Zoom?', ['F2', 'F8', 'F10', 'F12'], 0),
            q_mcq('Por que o CorelDRAW é referência em gráficas e comunicação visual?', ['Porque gera vetores precisos prontos para impressão e corte', 'Porque só edita vídeos', 'Porque não usa cores', 'Porque roda apenas no celular'], 0),
        ], 'Excelente! Você domina a interface e a base vetorial do CorelDRAW!'),
        'prova' => provaPack('Prova · Módulo 1 — Fundamentos e Interface', buildProva30([
            q_mcq('Um cliente pediu um logotipo que será usado tanto em um lápis quanto em um outdoor. Qual tipo de arte você deve criar no CorelDRAW?', ['Arte vetorial (.cdr)', 'Imagem bitmap 72 dpi', 'Print de tela JPG', 'GIF'], 0),
            q_input('Qual tecla enquadra todos os objetos do projeto na janela (F4)?', 'F4'),
            q_mcq('Como remover o preenchimento de um retângulo deixando apenas o contorno?', ['Clique esquerdo no ícone X (Sem cor) da paleta', 'Clique direito no Preto', 'Delete', 'Ctrl+E'], 0),
            q_mcq('Qual barra exibe as coordenadas X/Y, largura e altura exatas do objeto selecionado?', ['Barra de Propriedades', 'Caixa de Ferramentas', 'Barra de Título', 'Paleta CMYK'], 0),
            q_mcq('Ao usar a versão PT-BR do CorelDRAW 2021–2024, qual o nome da barra lateral esquerda com as ferramentas de desenho?', ['Caixa de Ferramentas', 'Gerenciador de Impressão', 'Tabela de Fontes', 'PowerTRACE'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Parabéns! Você concluiu a Prova do Módulo 1!'),
    ],
    // MÓDULO 2
    [
        'ordem' => 2,
        'titulo' => '02 · [Basico] Formas Geométricas, Alinhamento, Camadas e Mosaico',
        'desc' => 'Retângulo (F6), Elipse (F7), Polígono, alinhamento (P, C, E), camadas e impressão em mosaico.',
        'resumo' => "Missão 2 — Formas Geométricas, Alinhamento e Organização\n\nTodo grande projeto de design nasce de formas geométricas bem alinhadas. Aqui dominamos Retângulo (F6), Elipse (F7), Polígono (Y), travamento 1:1 com Ctrl, alinhamento instantâneo por teclado (P, C, E) e Gerenciador de Objetos/Camadas.\n\nChecklist:\n[ ] Assistir aos vídeos oficiais de Retângulo, Elipse, Alinhamento e Camadas\n[ ] Ler o Guia PDF do Módulo 02\n[ ] Praticar os Cards Flip e concluir a Arena 02\n[ ] Realizar o Quiz do Módulo 2",
        'videos' => [
            vid('Vídeo 1 · Ferramenta Retângulo no CorelDRAW — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/9D4xr8j0sTc', 'Como desenhar retângulos, quadrados perfeitos e arredondar cantos.'),
            vid('Vídeo 2 · Ferramenta Elipse no CorelDRAW — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/Bt4WTebCQZ0', 'Elipses, círculos perfeitos, setores (tortas) e arcos.'),
            vid('Vídeo 3 · Alinhar e Distribuir Objetos — Créditos: CorelDRAW', 'https://www.youtube.com/embed/2IC9AjACIyQ', 'Técnicas profissionais de alinhamento e distribuição com atalhos.'),
            vid('Vídeo 4 · Trabalhando com Camadas (Layers) — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/YX8jo1y_m1Y', 'Organização de projetos complexos usando o Docker Objetos/Camadas.'),
            vid('Vídeo PT-BR · Desenhando no CorelDRAW Usando Apenas Retângulos — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/j3q-HJkdFQ0', 'Prática em Português do Brasil construindo ilustração com formas geométricas (retângulos).'),
            vid('Vídeo PT-BR · Como Arredondar Cantos no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/n6smi71OvvA', 'Edição de cantos em formas geométricas explicada em Português do Brasil.'),
            vid('Vídeo PT-BR · Ferramentas de Alinhamento e Distribuição (L, R, T, B, C, E, P) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/b_m9I4I2lL4', 'Alinhamento e distribuição de objetos com atalhos em Português do Brasil.'),
            vid('Vídeo PT-BR · Painel de Objetos (Camadas e Páginas) no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/3JRtdFbanRo', 'Como gerenciar camadas, ordem e objetos no CorelDRAW em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('F6', 'Ativa a Ferramenta Retângulo.', 'Ferramenta'),
            flip('F7', 'Ativa a Ferramenta Elipse.', 'Ferramenta'),
            flip('Ctrl + Arrastar', 'Trava proporção 1:1 (quadrado perfeito ou círculo perfeito).', 'Atalho'),
            flip('Shift + Arrastar', 'Desenha a forma a partir do ponto central.', 'Atalho'),
            flip('Tecla P', 'Centraliza o objeto selecionado exatamente no centro da página.', 'Alinhamento'),
            flip('Teclas C e E', 'Alinham dois ou mais objetos selecionados pelos centros (Vertical e Horizontal).', 'Alinhamento'),
            flip('Ctrl+D / Tecla +', 'Duplica o objeto selecionado (Ctrl+D aplica deslocamento; + duplica exatamente em cima).', 'Atalho'),
            flip('Ctrl+PageUp / PageDown', 'Move o objeto 1 nível para frente ou 1 nível para trás na camada.', 'Ordenação'),
            flip('Shift+PageUp / PageDown', 'Envia o objeto para a frente total ou fundo total da camada.', 'Ordenação'),
            flip('Impressão em Mosaico', 'Divide um pôster grande em várias folhas A4 com marcas de corte para colagem.', 'Impressão'),
        ],
        'quiz' => quizPack('Quiz · Formas Geométricas e Alinhamento', [
            q_input('Qual tecla ativa a Ferramenta Retângulo?', 'F6'),
            q_input('Qual tecla ativa a Ferramenta Elipse?', 'F7'),
            q_mcq('Qual tecla seguramos ao arrastar uma Elipse para criar um círculo perfeito?', ['Ctrl', 'Esc', 'Tab', 'CapsLock'], 0),
            q_input('Qual tecla centraliza um objeto no meio da página?', 'P'),
            q_mcq('Com dois objetos selecionados, quais teclas alinham seus centros?', ['C e E', 'F2 e F4', 'Q e W', 'Z e X'], 0),
            q_match('Associe o atalho à ação geométrica.', [
                ['F6', 'Retângulo'],
                ['F7', 'Elipse'],
                ['P', 'Centralizar na página'],
                ['+', 'Duplicar exatamente no mesmo lugar'],
            ]),
            q_mcq('Para colocar um objeto atrás de TODOS os outros na camada:', ['Shift+PageDown', 'Ctrl+Z', 'F4', 'Ctrl+I'], 0),
            q_mcq('Na Barra de Propriedades do Retângulo, podemos:', ['Arredondar ou chanfrar os cantos com precisão em mm', 'Converter para áudio', 'Deletar o Windows', 'Mudar o idioma'], 0),
            q_mcq('O Docker Objetos (Gerenciador de Objetos) serve para:', ['Visualizar, renomear, ocultar, bloquear e reordenar camadas e objetos', 'Navegar na internet', 'Fazer chamadas de vídeo', 'Editar planilhas'], 0),
            q_mcq('O recurso de Impressão em Mosaico é útil quando:', ['Queremos imprimir uma arte grande (ex: A1) dividida em várias folhas A4', 'Queremos apagar nós', 'Queremos exportar SVG', 'Queremos usar RGB'], 0),
        ], 'Show! Suas formas e alinhamentos agora têm precisão cirúrgica!'),
    ],
    // MÓDULO 3
    [
        'ordem' => 3,
        'titulo' => '03 · [Basico] Caixa de Ferramentas, Importação (Ctrl+I) e Bézier',
        'desc' => 'Importação de referência, bloqueio de imagem e traçado vetorial com a ferramenta Bézier.',
        'resumo' => "Missão 3 — Caixa de Ferramentas, Importação e Bézier\n\nAqui começa a verdadeira vetorização! Aprendemos a importar imagens de referência com Ctrl+I, bloqueá-las para não saírem do lugar e traçar contornos precisos ponto a ponto com a Ferramenta Bézier.\n\nDica de Design: Posicione nós apenas nos pontos extremos das curvas (topo, base, laterais). Menos nós = curvas mais elegantes!\n\nChecklist:\n[ ] Assistir à Aula 3 do Prof. Elias e aos vídeos complementares oficiais\n[ ] Ler o Guia PDF do Módulo 03\n[ ] Praticar os Cards Flip e concluir a Arena 03\n[ ] Concluir Quiz e Prova do Módulo 3",
        'videos' => [
            vid('Vídeo Principal · Aula 03: Caixa de Ferramentas, Importação e Bézier (Prof. Elias)', 'https://www.youtube.com/embed/3-4c5fbFfRs', 'Aula 03 do Prof. Elias Gomes sobre importação de referência, bloqueio e traçado com Bézier.'),
            vid('Vídeo Complementar · Visão Geral da Caixa de Ferramentas — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/cZpUOJemClI', 'Tour oficial pelos principais grupos de ferramentas do CorelDRAW.'),
            vid('Vídeo Complementar · Dominando Ferramentas de Curva e Bézier — Créditos: CorelDRAW', 'https://www.youtube.com/embed/raJUw_ednsg', 'Passo a passo oficial para desenhar curvas suaves com Bézier e Caneta.'),
            vid('Vídeo PT-BR · Principais Atalhos da Caixa de Ferramentas no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/MNSpJsWaAoY', 'Guia em Português do Brasil com os principais atalhos de teclado e produtividade.'),
            vid('Vídeo PT-BR · Como Importar Arquivos AI e EPS no CorelDRAW (Ctrl+I) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/COkOfTh846c', 'Importação (Ctrl+I) e compatibilidade de vetores externos em Português do Brasil.'),
            vid('Vídeo PT-BR · Desenhando com as Ferramentas de Curvas e Bézier — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/TNvLD_0i71M', 'Aula em Português do Brasil sobre Bézier, Caneta e Mão Livre no CorelDRAW.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('Ctrl+I', 'Atalho para Importar imagens bitmap ou outros arquivos para o documento.', 'Atalho'),
            flip('Botão direito > Bloquear', 'Trava a imagem de referência para que não se mova ao clicar por cima.', 'Fluxo'),
            flip('Ferramenta Bézier', 'Desenha segmentos retos (cliques) e curvas (clique + arrasto) ponto a ponto.', 'Ferramenta'),
            flip('Alças de Bézier', 'Hastes que controlam a direção e a intensidade da curvatura de um nó.', 'Vetorização'),
            flip('Fechar Caminho', 'Conectar o último nó ao primeiro nó inicial para permitir preenchimento interno.', 'Vetorização'),
            flip('Menos Nós', 'Boa prática: usar o mínimo de nós possível para obter curvas limpas e fluidas.', 'Design'),
            flip('Ferramenta Caneta (Pen)', 'Semelhante à Bézier, mas mostra uma pré-visualização da linha antes do próximo clique.', 'Ferramenta'),
            flip('B-Spline', 'Cria curvas extremamente orgânicas por pontos de controle externos sem quebras bruscas.', 'Ferramenta'),
            flip('Desbloquear', 'Botão direito > Desbloquear libera a referência ao concluir a vetorização.', 'Fluxo'),
            flip('Barra de Propriedades (Bézier)', 'Permite ajustar espessura de contorno e estilo de ponta da linha.', 'Interface'),
        ],
        'quiz' => quizPack('Quiz · Importação e Ferramenta Bézier', [
            q_input('Qual atalho importa uma imagem de referência para o CorelDRAW?', 'Ctrl+I'),
            q_mcq('Como travar a imagem de referência para ela não sair do lugar enquanto você contorna?', ['Botão direito na imagem > Bloquear', 'Pressionar F4', 'Converter em texto', 'Exportar PNG'], 0),
            q_mcq('Qual ferramenta desenha linhas e curvas ponto a ponto com alças de controle?', ['Bézier', 'Zoom', 'Conta-gotas', 'Tabela'], 0),
            q_mcq('Por que um contorno feito com Bézier às vezes não aceita preenchimento de cor?', ['Porque o caminho está aberto (não conectou o último nó ao primeiro)', 'Porque está bloqueado o monitor', 'Porque falta internet', 'Porque usa CMYK'], 0),
            q_mcq('Qual a regra de ouro sobre quantidade de nós ao vetorizar com Bézier?', ['Usar o mínimo necessário de nós para curvas mais limpas', 'Colocar 500 nós por centímetro', 'Nunca usar nós', 'Usar apenas quadrados'], 0),
            q_match('Associe a ação ao recurso correto.', [
                ['Ctrl+I', 'Importar imagem de referência'],
                ['Bloquear', 'Impedir movimentação acidental da foto'],
                ['Bézier', 'Traçar pontos e curvas vetoriais'],
                ['Fechar caminho', 'Permitir preenchimento interno do vetor'],
            ]),
            q_mcq('Ao segurar e arrastar com a Bézier ao clicar, o CorelDRAW cria:', ['Um nó com alças de curva', 'Um arquivo PDF', 'Uma tabela', 'Um novo documento'], 0),
            q_mcq('Qual ferramenta similar à Bézier mostra uma prévia da curva antes do clique?', ['Caneta (Pen)', 'Borracha', 'Retângulo', 'Mão'], 0),
            q_mcq('Ao terminar de vetorizar sobre a foto, o que fazemos com a imagem de referência?', ['Desbloqueamos e ocultamos/removemos', 'Deixamos por cima do vetor', 'Transformamos em fonte', 'Duplicamos 10 vezes'], 0),
            q_mcq('Para dar zoom rápido na região que está sendo contornada e voltar à visão geral usamos:', ['F2 e F4', 'F8 e F12', 'Ctrl+Q e Ctrl+E', 'Alt+F4'], 0),
        ], 'Excelente! Você já sabe importar referências e traçar com Bézier!'),
        'prova' => provaPack('Prova · Módulo 3 — Importação, Referência e Bézier', buildProva30([
            q_input('Qual atalho importa um bitmap de referência para o documento (Ctrl+I)?', 'Ctrl+I'),
            q_mcq('Qual o fluxo profissional ao vetorizar um logotipo ou personagem enviado como JPG?', ['Importar (Ctrl+I), Bloquear a referência, Traçar com Bézier em camadas e Desbloquear/Remover no fim', 'Desenhar sem importar', 'Exportar JPG direto sem vetorizar', 'Aumentar o brilho da tela'], 0),
            q_mcq('Se um contorno desenhado com Bézier não preenche ao clicar com o botão esquerdo na paleta, o que falta?', ['Fechar a curva conectando o nó final ao inicial', 'Pressionar F8', 'Mudar para RGB', 'Reiniciar o PC'], 0),
            q_mcq('Qual ferramenta cria curvas orgânicas usando pontos de controle externos sem quinas?', ['B-Spline', 'Retângulo', 'Texto', 'Conta-gotas'], 0),
            q_mcq('Ao concluir o contorno do rosto de um personagem, quanto menos nós você usar:', ['Mais suave, editável e profissional fica a curva', 'Pior fica o arquivo', 'Maior o serrilhado', 'Mais lento fica o PDF'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 3 concluída com sucesso!'),
    ],
    // MÓDULO 4
    [
        'ordem' => 4,
        'titulo' => '04 · [Basico] Ferramenta Forma (F10), Nós e Conversão em Curvas',
        'desc' => 'Edição cirúrgica de nós (Cúspide, Suave, Simétrico), Ctrl+Q, Faca, Borracha e Segmento Virtual.',
        'resumo' => "Missão 4 — Ferramenta Forma (F10), Nós e Conversão em Curvas\n\nTraçar com Bézier é metade do caminho; refinar com a Ferramenta Forma (F10) é o que separa o amador do profissional. Aprenda a converter formas em curvas (Ctrl+Q), alternar nós Cúspide, Suave e Simétrico e limpar sobras com Excluir Segmento Virtual.\n\nChecklist:\n[ ] Assistir aos vídeos oficiais de Nós, Ferramenta Forma e Corte/Limpeza\n[ ] Ler o Guia PDF do Módulo 04\n[ ] Praticar os Cards Flip e concluir a Arena 04\n[ ] Realizar o Quiz do Módulo 4",
        'videos' => [
            vid('Vídeo 1 · Trabalhando com Curvas e Nós (Passo a Passo) — Créditos: CorelDRAW', 'https://www.youtube.com/embed/7QIadz6YmA8', 'Guia completo oficial de edição de curvas e nós no CorelDRAW.'),
            vid('Vídeo 2 · Ferramentas de Edição de Forma (F10) — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/VrLQRDSwg1Q', 'Como usar Forma, Suavizar, Manchar, Redemoinho e outros recursos.'),
            vid('Vídeo 3 · Cortar, Faca, Borracha e Edição Precisa — Créditos: CorelDRAW', 'https://www.youtube.com/embed/UcxpcvzN4E8', 'Como dividir, apagar e limpar segmentos vetoriais rapidamente.'),
            vid('Vídeo PT-BR · Arredondar Cantos de Curvas e Objetos (Filete/Chanfro) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/4LloRkXtDlg', 'Edição de cantos em curvas e polígonos em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Separar Partes de um Objeto (Ctrl+K / Curvas) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/jNUUhIAONSM', 'Como separar curvas e quebrar objetos combinados em Português do Brasil.'),
            vid('Vídeo PT-BR · Edição e Verificação de Nós Vetoriais no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/3Vymv5g5R40', 'Verificação e limpeza de nós vetoriais em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('F10', 'Ativa a Ferramenta Forma para selecionar, mover e editar nós e alças.', 'Atalho'),
            flip('Ctrl+Q', 'Converte formas geométricas (retângulo, elipse) ou texto em curvas editáveis.', 'Atalho'),
            flip('Converter em Curva', 'Botão na Barra de Propriedades (F10) que transforma um segmento reto em curva ajustável.', 'Nós'),
            flip('Nó Cúspide', 'As duas alças se movem de forma independente — ideal para quinas e bicos agudos.', 'Tipo de nó'),
            flip('Nó Suave', 'As duas alças ficam alinhadas (180°), mas com comprimentos independentes — transição macia.', 'Tipo de nó'),
            flip('Nó Simétrico', 'Alças alinhadas e com exatamente o mesmo comprimento dos dois lados.', 'Tipo de nó'),
            flip('Duplo clique no nó (F10)', 'Exclui o nó selecionado.', 'Atalho'),
            flip('Duplo clique na linha (F10)', 'Adiciona um novo nó exatamente naquele ponto.', 'Atalho'),
            flip('Excluir Segmento Virtual', 'Apaga instantaneamente linhas que se cruzam até o ponto de intersecção.', 'Ferramenta'),
            flip('Ferramenta Faca', 'Divide um objeto fechado em duas partes independentes ao traçar um corte.', 'Ferramenta'),
        ],
        'quiz' => quizPack('Quiz · Ferramenta Forma (F10) e Edição de Nós', [
            q_input('Qual tecla ativa a Ferramenta Forma?', 'F10'),
            q_input('Qual atalho converte um retângulo ou texto em curvas editáveis?', 'Ctrl+Q'),
            q_mcq('Qual tipo de nó permite mover cada alça de forma independente para criar uma quina aguda?', ['Cúspide', 'Simétrico', 'Suave', 'Bloqueado'], 0),
            q_mcq('Na Ferramenta Forma (F10), dar duplo clique em um nó existente:', ['Exclui o nó', 'Exporta PNG', 'Gira 90°', 'Muda para CMYK'], 0),
            q_mcq('Na Ferramenta Forma (F10), dar duplo clique sobre um segmento de linha:', ['Adiciona um novo nó', 'Apaga o objeto', 'Fecha o CorelDRAW', 'Duplica a página'], 0),
            q_match('Associe o tipo de nó ao seu comportamento.', [
                ['Cúspide', 'Alças independentes (quinas/ângulos)'],
                ['Suave', 'Alças alinhadas com tamanhos independentes'],
                ['Simétrico', 'Alças alinhadas e exatamente iguais'],
                ['Ctrl+Q', 'Converter forma/texto em curvas'],
            ]),
            q_mcq('Qual ferramenta apaga rapidamente sobras de linhas que se cruzam?', ['Excluir Segmento Virtual', 'Conta-gotas', 'Texto', 'Polígono'], 0),
            q_mcq('Se você tentar puxar um único canto de um Retângulo com F10 e todos os cantos arredondarem juntos, o que precisa fazer para mover só um nó livremente?', ['Converter o retângulo em curvas (Ctrl+Q)', 'Mudar para RGB', 'Apertar F4', 'Exportar JPG'], 0),
            q_mcq('Qual ferramenta corta um objeto fechado em duas metades vetoriais?', ['Faca', 'Lupa', 'Mão', 'B-Spline'], 0),
            q_mcq('Para transformar uma linha reta entre dois nós em uma curva moldável no F10, clicamos na linha e escolhemos:', ['Converter em curva na Barra de Propriedades', 'Aparar', 'Soldar', 'Desagrupar'], 0),
        ], 'Perfeito! Você agora controla cada nó e curva com total precisão!'),
    ],
    // MÓDULO 5
    [
        'ordem' => 5,
        'titulo' => '05 · [Intermediario] Modelagem Booleana: Soldar, Aparar, Intersecção e Simplificar',
        'desc' => 'Operações booleanas de modelagem de formas e criação de ícones e logotipos.',
        'resumo' => "Missão 5 — Modelagem Booleana (Soldar, Aparar e Intersecção)\n\nEm vez de desenhar tudo ponto a ponto na Bézier, designers experientes constroem formas complexas combinando círculos e retângulos com Soldar, Aparar (Trim), Intersecção e Preenchimento Inteligente.\n\nChecklist:\n[ ] Assistir à Aula 5 do Prof. Elias e aos vídeos oficiais de Modelagem e Ícones\n[ ] Ler o Guia PDF do Módulo 05\n[ ] Testar o Simulador Booleano na Arena 05\n[ ] Concluir Quiz e Prova do Módulo 5",
        'videos' => [
            vid('Vídeo Principal · Aula 05: Aparar (Trim), Intersecção e Cores (Prof. Elias)', 'https://www.youtube.com/embed/NiJrvVn3DsE', 'Aula 05 do Prof. Elias Gomes com modelagem booleana aplicada na prática.'),
            vid('Vídeo Complementar · Soldar, Aparar e Combinar — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/YJfkX-YOVbY', 'Guia oficial detalhado de operações booleanas no CorelDRAW.'),
            vid('Vídeo Complementar · Criando um Ícone Vetorial — Créditos: CorelDRAW', 'https://www.youtube.com/embed/ZSa7y63B1iE', 'Aplicação prática de formas e modelagem na criação de ícones.'),
            vid('Vídeo PT-BR · Como Aparar ou Soldar Elementos no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/XVWhhLhKn4M', 'Operações booleanas (Soldar e Aparar) passo a passo em Português do Brasil.'),
            vid('Vídeo PT-BR · Desenhando Símbolos com Formas Simples e Modelagem — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/6u2g9kYPTVg', 'Construção de ícones e símbolos com operações booleanas em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('Soldar (Weld)', 'Funde dois ou mais objetos sobrepostos em um único contorno contínuo.', 'Booleana'),
            flip('Aparar (Trim)', 'Usa o objeto da frente como cortador para morder/recortar o objeto de trás.', 'Booleana'),
            flip('Intersecção (Intersect)', 'Cria um novo objeto apenas na área onde os objetos selecionados se cruzam.', 'Booleana'),
            flip('Simplificar', 'Remove áreas sobrepostas escondidas atrás dos objetos frontais.', 'Booleana'),
            flip('Combinar (Ctrl+L)', 'Une caminhos criando vazados (furos) onde as formas se sobrepõem.', 'Booleana'),
            flip('Separar (Ctrl+K)', 'Separa subcaminhos de um objeto combinado ou texto.', 'Atalho'),
            flip('Preenchimento Inteligente', 'Detecta qualquer área fechada por cruzamento de linhas e cria um novo vetor colorido.', 'Ferramenta'),
            flip('Ordem de Seleção no Aparar', 'O último objeto selecionado (ou o objeto fonte) recorta o objeto alvo.', 'Dica'),
            flip('Verso menos Frente', 'Mantém apenas o objeto de trás com a área da frente recortada e removida.', 'Booleana'),
            flip('Frente menos Verso', 'Mantém apenas o objeto da frente com a área de trás recortada.', 'Booleana'),
        ],
        'quiz' => quizPack('Quiz · Modelagem Booleana', [
            q_mcq('Qual operação une duas formas sobrepostas em um único contorno sem linhas internas?', ['Soldar (Weld)', 'Aparar (Trim)', 'Bloquear', 'Agrupar'], 0),
            q_mcq('Qual operação usa uma forma sobreposta para recortar outra (como a mordida da maçã)?', ['Aparar (Trim)', 'Soldar (Weld)', 'Exportar', 'Zoom'], 0),
            q_mcq('Qual operação cria um terceiro objeto apenas na zona em comum entre dois objetos?', ['Intersecção', 'Excluir', 'Texto', 'Espiral'], 0),
            q_input('Qual atalho combina dois objetos criando áreas vazadas onde se cruzam (Ctrl+L)?', 'Ctrl+L'),
            q_mcq('Qual ferramenta cria um novo vetor colorido clicando dentro de áreas fechadas por linhas cruzadas?', ['Preenchimento Inteligente (Smart Fill)', 'Borracha', 'Faca', 'Mão'], 0),
            q_match('Associe cada operação booleana ao resultado.', [
                ['Soldar', 'Funde formas em uma só'],
                ['Aparar', 'Recorta o objeto alvo usando outro'],
                ['Intersecção', 'Extrai só a área sobreposta'],
                ['Combinar (Ctrl+L)', 'Une caminhos criando vazados'],
            ]),
            q_mcq('Qual a diferença entre Agrupar (Ctrl+G) e Soldar?', ['Agrupar mantém os objetos separados em um pacote; Soldar funde tudo em um único contorno', 'Não há diferença', 'Soldar apaga as cores', 'Agrupar converte em JPG'], 0),
            q_mcq('Onde aparecem os botões Soldar, Aparar e Intersecção quando 2 ou mais objetos estão selecionados?', ['Na Barra de Propriedades', 'Na Paleta de Cores', 'No Menu Ajuda', 'Na Barra de Rolagem'], 0),
            q_mcq('Qual operação é ideal para criar um brilho ou sombra interna exata dentro de um personagem sem vazar para fora?', ['Intersecção', 'Impressão em mosaico', 'Bloquear', 'F4'], 0),
            q_mcq('Para separar um objeto vazado que foi combinado com Ctrl+L, usamos:', ['Ctrl+K (Separar)', 'Ctrl+I', 'F2', 'F8'], 0),
        ], 'Mandou bem! Modelagem booleana dominada!'),
        'prova' => provaPack('Prova · Módulo 5 — Operações Booleanas e Ícones', buildProva30([
            q_mcq('Você desenhou um círculo azul e um retângulo amarelo por cima. Quer que o retângulo recorte um pedaço do círculo. Qual operação usar?', ['Aparar (Trim)', 'Soldar (Weld)', 'Agrupar (Ctrl+G)', 'Exportar PNG'], 0),
            q_mcq('Para unir 3 círculos formando o desenho de uma nuvem única com um só contorno:', ['Soldar (Weld)', 'Aparar', 'Faca', 'Texto'], 0),
            q_input('Qual atalho combina formas criando vazados onde há sobreposição (Ctrl+L)?', 'Ctrl+L'),
            q_mcq('Qual ferramenta agiliza colorir desenhos feitos com várias linhas que se cruzam?', ['Preenchimento Inteligente (Smart Fill)', 'Lupa', 'Régua', 'PowerTRACE'], 0),
            q_mcq('Para manter apenas a área exata onde um reflexo branco cruza a lente de um óculos:', ['Intersecção (Intersect)', 'Simplificar', 'Desagrupar', 'F4'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 5 concluída com sucesso!'),
    ],
    // MÓDULO 6
    [
        'ordem' => 6,
        'titulo' => '06 · [Intermediario] Cores (RGB vs CMYK), Gradientes, Conta-gotas e Harmonia',
        'desc' => 'Acabamento vetorial, Conta-gotas, RGB vs CMYK, Preenchimento Gradiente (G) e harmonia de cores.',
        'resumo' => "Missão 6 — Cores (RGB vs CMYK), Gradientes e Harmonia\n\nCores comunicam emoção antes mesmo de o leitor ler uma palavra. Aqui unimos a Aula 6 do Prof. Elias (acabamento vetorial e Conta-gotas) com teoria cromática essencial de Design Gráfico: RGB para telas, CMYK para impressão, regra 60-30-10 e Gradientes (G).\n\nChecklist:\n[ ] Assistir à Aula 6 do Prof. Elias e aos vídeos oficiais de Cores e Gradientes\n[ ] Ler o Guia PDF do Módulo 06\n[ ] Explorar o Estúdio Cromático na Arena 06\n[ ] Concluir o Quiz do Módulo 6",
        'videos' => [
            vid('Vídeo Principal · Aula 06: Acabamento Vetorial, Ordenação e Conta-gotas (Prof. Elias)', 'https://www.youtube.com/embed/YjGU2QDu8uw', 'Aula 06 do Prof. Elias Gomes finalizando a vetorização com Conta-gotas e ordenação.'),
            vid('Vídeo Complementar · Entendendo RGB, CMYK e Modos de Cor — Créditos: CorelDRAW', 'https://www.youtube.com/embed/p75Iv-JJOSc', 'Explicação oficial sobre quando usar RGB, CMYK, Tons de Cinza e Paletas.'),
            vid('Vídeo Complementar · Criando Gradientes (Fountain Fill) — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/E087ACwZWvM', 'Como criar degradês lineares, radiais e cônicos profissionais.'),
            vid('Vídeo Complementar · Harmonias de Cores no CorelDRAW — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/euNecd-PsT8', 'Usando o Docker Estilos de Cor para criar paletas harmônicas.'),
            vid('Vídeo PT-BR · O que é CMYK e o que é RGB? Qual a Diferença? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ICu0G5aqCO8', 'Diferença prática entre CMYK (impressão) e RGB (telas) em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Usar a Paleta de Cores do CorelDRAW do Jeito Certo — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/lrnTsf42oSw', 'Gestão de paletas CMYK, RGB e Pantone no CorelDRAW em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Usar o Degradê (Efeito Gradiente) no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/y6FPDoBY2IA', 'Preenchimento gradiente linear, radial e ajustes em Português do Brasil.'),
            vid('Vídeo PT-BR · Copiar Degradê de Imagem com Conta-gotas no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/RhUshi9ihPA', 'Uso do Conta-gotas para capturar e reproduzir gradientes em Português do Brasil.'),
            vid('Vídeo PT-BR · Harmonia das Cores: Combinações e Paletas — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Ir8KkOXasyg', 'Teoria e harmonia das cores aplicada ao design gráfico em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('RGB', 'Red, Green, Blue (Luz). Padrão obrigatório para telas, web, Instagram e TV.', 'Design / Cor'),
            flip('CMYK', 'Cyan, Magenta, Yellow, Black (Tinta). Padrão obrigatório para gráfica e impressos.', 'Design / Cor'),
            flip('Conta-gotas', 'Captura a cor exata de um bitmap ou objeto e aplica no seu vetor.', 'Ferramenta'),
            flip('Tecla G', 'Ativa o Preenchimento Interativo (Gradiente / Fountain Fill) diretamente na tela.', 'Atalho'),
            flip('Regra 60-30-10', '60% cor dominante, 30% cor secundária, 10% cor de destaque/CTA.', 'Design'),
            flip('Cores Análogas', 'Cores vizinhas no círculo cromático — geram harmonia suave e elegante.', 'Design'),
            flip('Cores Complementares', 'Cores opostas no círculo cromático — geram alto contraste e destaque.', 'Design'),
            flip('Estilos de Cor', 'Docker que vincula cores do projeto para trocar toda a paleta com 1 clique.', 'CorelDRAW'),
            flip('Preto Puro (K:100)', 'C:0 M:0 Y:0 K:100 — ideal para textos pequenos impressos sem borrar.', 'Gráfica'),
            flip('Contorno Hairline / Espessura', 'F12 abre a janela Caneta de Contorno para ajustar espessura, cantos e escala.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz · Cores, Gradientes e Harmonia', [
            q_input('Qual modo de cor devemos usar para artes que serão impressas em gráfica?', 'CMYK'),
            q_input('Qual modo de cor devemos usar para posts de Instagram e sites?', 'RGB'),
            q_input('Qual tecla ativa o Preenchimento Interativo (Gradiente) na tela?', 'G'),
            q_mcq('Qual ferramenta captura a cor exata de uma foto de referência?', ['Conta-gotas de Cor', 'Faca', 'Borracha', 'Retângulo'], 0),
            q_mcq('Na regra de design 60-30-10, os 10% correspondem à:', ['Cor de destaque / chamada para ação', 'Cor do papel', 'Espessura da linha', 'Resolução'], 0),
            q_match('Associe o conceito cromático ao seu significado.', [
                ['RGB', 'Telas e redes sociais'],
                ['CMYK', 'Impressão gráfica'],
                ['Conta-gotas', 'Capturar cor exata de imagem'],
                ['F12', 'Configurar Caneta de Contorno'],
            ]),
            q_mcq('Cores opostas no círculo cromático (ex: azul e laranja) são chamadas de:', ['Complementares', 'Monocromáticas', 'Tons de cinza', 'Invisíveis'], 0),
            q_mcq('Qual vantagem de usar Estilos de Cor no CorelDRAW?', ['Alterar uma cor mestra atualiza todos os objetos vinculados automaticamente', 'Apaga o arquivo', 'Converte para MP3', 'Bloqueia o mouse'], 0),
            q_mcq('Em textos pequenos impressos (ex: telefone em cartão de visita), recomenda-se usar:', ['Preto puro K:100', 'Preto calçado 400%', 'RGB puro', 'Amarelo claro no branco'], 0),
            q_mcq('Qual atalho abre a janela detalhada de Caneta de Contorno (espessura, cantos arredondados, atrás do preenchimento)?', ['F12', 'F4', 'F8', 'F2'], 0),
        ], 'Excelente! Seu olhar cromático está afiado como o de um Diretor de Arte!'),
    ],
    // MÓDULO 7
    [
        'ordem' => 7,
        'titulo' => '07 · [Intermediario] Rastreio, Projeto Ursinho e Tipografia (Artístico, Parágrafo e Caminho)',
        'desc' => 'Introdução ao Projeto Ursinho e domínio completo da Ferramenta Texto (F8) e Texto no Caminho.',
        'resumo' => "Missão 7 — Projeto Ursinho e Tipografia Profissional\n\nCombinamos a aula do Prof. Elias (início do projeto Ursinho + Ferramenta Texto) com a Masterclass oficial de Tipografia do CorelDRAW: Texto Artístico (1 clique) vs Texto de Parágrafo (caixa), Ajustar Texto ao Caminho para selos/logos, Quebrar Texto (Ctrl+K) e hierarquia tipográfica.\n\nChecklist:\n[ ] Assistir à aula do Prof. Elias e às aulas oficiais de Tipografia e Texto no Caminho\n[ ] Ler o Guia PDF do Módulo 07\n[ ] Concluir a Arena 07, Quiz e Prova do Módulo 7",
        'videos' => [
            vid('Vídeo Principal · Projeto Ursinho e Ferramenta Texto (Prof. Elias)', 'https://drive.google.com/file/d/1MXTw185wPjeMC9kuqhuWq4pfnW6p_upk/preview', 'Aula do Prof. Elias Gomes iniciando o novo projeto (Ursinho) e demonstrando a Ferramenta Texto.'),
            vid('Vídeo Complementar · Masterclass de Tipografia e Fontes — Créditos: CorelDRAW', 'https://www.youtube.com/embed/AU7Hbt9p1Ak', 'Aula completa oficial sobre tipografia, fontes e composição textual no CorelDRAW.'),
            vid('Vídeo Complementar · Ajustar Texto ao Caminho — Créditos: CorelDRAW', 'https://www.youtube.com/embed/ZJbEZEM3tlE', 'Tutorial oficial de como ajustar texto artístico e de parágrafo em curvas e círculos.'),
            vid('Vídeo PT-BR · Como Editar Textos no CorelDRAW (Artístico, Parágrafo e Curvas) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/VqrVuo8lIJw', 'Texto artístico vs. parágrafo, justificação e conversão em curvas em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Colocar Texto em Círculo (Texto ao Caminho) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/9sHZyIBH0jc', 'Ajustar texto ao caminho (Fit Text to Path) em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Ajustar Objetos e Textos ao Caminho no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/cqW1hBvtXNc', 'Distribuição de elementos ao longo de curvas e caminhos em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('F8', 'Ativa a Ferramenta Texto.', 'Atalho'),
            flip('Texto Artístico', 'Criado com 1 clique na tela — ideal para títulos, logos e frases curtas.', 'Tipografia'),
            flip('Texto de Parágrafo', 'Criado clicando e arrastando uma caixa — ideal para textos longos, colunas e folders.', 'Tipografia'),
            flip('Ajustar Texto ao Caminho', 'Menu Texto > Ajustar texto ao caminho faz letras seguirem círculos ou curvas Bézier.', 'Recurso'),
            flip('Ctrl+K (Quebrar)', 'Separa linhas de um Texto Artístico em objetos independentes (e depois caracteres).', 'Atalho'),
            flip('Ctrl+Q em Texto', 'Converte as letras em curvas vetoriais editáveis (essencial no fechamento gráfico).', 'Atalho'),
            flip('Kerning / Espaçamento', 'Ajuste da distância entre pares de letras com a Ferramenta Forma (F10).', 'Design'),
            flip('Hierarquia Tipográfica', 'Diferenciar Título, Subtítulo e Corpo por tamanho e peso para guiar a leitura.', 'Design'),
            flip('Regra das 2 Fontes', 'Em um mesmo layout, evite misturar mais de 2 famílias tipográficas distintas.', 'Design'),
            flip('Fontes Serifadas vs Sem Serifa', 'Serifadas transmitem tradição/editorial; Sem Serifa transmitem modernidade/clareza.', 'Design'),
        ],
        'quiz' => quizPack('Quiz · Tipografia e Ferramenta Texto', [
            q_input('Qual tecla ativa a Ferramenta Texto no CorelDRAW?', 'F8'),
            q_mcq('Como criamos um Texto Artístico (para títulos e logos)?', ['Com 1 clique simples na tela usando F8', 'Arrastando uma caixa grande', 'Com Ctrl+I', 'Com F4'], 0),
            q_mcq('Qual tipo de texto permite diagramar colunas e textos longos com quebra automática?', ['Texto de Parágrafo', 'Texto Artístico', 'PowerTRACE', 'Elipse'], 0),
            q_mcq('Qual comando faz um texto seguir a curva de um círculo para criar um carimbo ou selo?', ['Texto > Ajustar texto ao caminho', 'Objeto > PowerClip', 'Ctrl+E', 'Aparar'], 0),
            q_input('Qual atalho separa um texto de várias linhas em objetos independentes?', 'Ctrl+K'),
            q_match('Associe o conceito tipográfico ao seu uso.', [
                ['F8', 'Ferramenta Texto'],
                ['Texto Artístico', 'Títulos, logos e selos'],
                ['Texto de Parágrafo', 'Textos longos e colunas'],
                ['Ctrl+Q', 'Converter fontes em curvas'],
            ]),
            q_mcq('Qual ferramenta permite puxar o espaçamento entre letras/linhas diretamente na tela?', ['Ferramenta Forma (F10)', 'Conta-gotas', 'Borracha', 'Zoom'], 0),
            q_mcq('Boa prática de Design: quantas famílias de fontes no máximo devemos combinar em uma peça?', ['2 (ex: uma para título e outra para corpo)', '12 fontes diferentes', '1 fonte por palavra', 'Nenhuma'], 0),
            q_mcq('Após converter um texto em curvas (Ctrl+Q), ainda é possível corrigir um erro de digitação reescrevendo a palavra?', ['Não, pois virou desenho vetorial; por isso converta só na cópia final', 'Sim, basta apertar F8', 'Sim, automaticamente', 'Depende do monitor'], 0),
            q_mcq('Para alinhar um texto ajustado ao caminho do lado de dentro ou fora do círculo, ajustamos:', ['Distância do caminho e Espelhar texto na Barra de Propriedades', 'Apenas o zoom', 'Modo CMYK', 'Impressão em mosaico'], 0),
        ], 'Excelente! Tipografia e hierarquia visual sob controle!'),
        'prova' => provaPack('Prova · Módulo 7 — Tipografia e Projeto Ursinho', buildProva30([
            q_input('Qual tecla de função ativa a Ferramenta Texto (F8)?', 'F8'),
            q_mcq('Ao diagramar o verso de um folder com 3 blocos de texto corrido, devemos usar:', ['Texto de Parágrafo (caixa arrastada)', 'Texto Artístico com 1 clique', 'Polígono', 'Soldar'], 0),
            q_mcq('Qual menu possui a opção "Ajustar texto ao caminho"?', ['Texto', 'Bitmaps', 'Ajuda', 'Janela'], 0),
            q_input('Qual atalho quebra um texto de 3 linhas em 3 objetos separados (Ctrl+K)?', 'Ctrl+K'),
            q_mcq('Por que devemos manter uma cópia editável do texto antes de aplicar Ctrl+Q?', ['Porque após Ctrl+Q o texto vira curvas vetoriais e não pode mais ser editado como fonte', 'Porque Ctrl+Q apaga o arquivo', 'Porque muda de RGB para CMYK', 'Não precisa manter cópia'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 7 concluída com sucesso!'),
    ],
    // MÓDULO 8
    [
        'ordem' => 8,
        'titulo' => '08 · [Intermediario] PowerClip, Sombras, Transparência, Contorno e Efeitos',
        'desc' => 'Mascaramento não-destrutivo com PowerClip, Transparência Linear, Sombra realista, Contorno e Mistura.',
        'resumo' => "Missão 8 — PowerClip, Sombras, Transparência e Efeitos\n\nEleve o nível visual das suas artes! Aprenda a enquadrar fotos dentro de qualquer forma ou texto com PowerClip, criar fusões suaves com Transparência Linear, aplicar Sombras realistas com difusão suave e usar Contorno e Mistura (Blend).\n\nChecklist:\n[ ] Assistir aos vídeos oficiais de PowerClip, Transparência, Sombras e Mistura\n[ ] Ler o Guia PDF do Módulo 08\n[ ] Concluir a Arena 08 e o Quiz do Módulo 8",
        'videos' => [
            vid('Vídeo 1 · PowerClip no CorelDRAW — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/bF4H9-AvnRQ', 'Como colocar fotos e objetos dentro de recipientes vetoriais de forma não-destrutiva.'),
            vid('Vídeo 2 · Ferramenta Transparência — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/SOB3Ha0koC0', 'Transparência uniforme, gradiente linear e modos de mesclagem.'),
            vid('Vídeo 3 · Sombras Projetadas e Sombras Internas — Créditos: CorelDRAW', 'https://www.youtube.com/embed/Ehd5fwNmWYA', 'Como criar profundidade realista com sombras suaves.'),
            vid('Vídeo 4 · Ferramenta Mistura (Blend) — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/WRHi8pxHxOo', 'Transições progressivas de formas e cores com a ferramenta Mistura.'),
            vid('Vídeo PT-BR · Como Usar o PowerClip no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/vBV1PpCg9ug', 'Recipiente PowerClip e edição de conteúdo interno em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Usar Sombra Projetada no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/cWUNm-QwQBM', 'Ferramenta Sombreamento passo a passo em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Usar Transparência no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/osdIcLApM88', 'Transparência uniforme, gradiente e mesclagem em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Usar Contornos (Caneta de Contorno) no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/GutmyBGNBj4', 'Espessura, cor, cantos e escala de contorno em Português do Brasil.'),
            vid('Vídeo PT-BR · Ferramenta Contorno Interativo no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/UivwxhyAUVQ', 'Efeito Contorno interno, externo e central em Português do Brasil.'),
            vid('Vídeo PT-BR · Ferramenta Mistura (Blend) no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/tzK4guc5npg', 'Transições progressivas entre objetos em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('PowerClip', 'Insere fotos ou vetores dentro de um recipiente vetorial mantendo tudo editável.', 'Recurso'),
            flip('Editar PowerClip', 'Ctrl + clique no objeto (ou botão Editar) entra no recipiente para reposicionar o conteúdo.', 'Atalho'),
            flip('Transparência Linear', 'Faz uma imagem desaparecer gradualmente para se fundir ao fundo.', 'Efeito'),
            flip('Modos de Mesclagem', 'Multiplicar, Tela, Sobrepor — alteram como a transparência interage com o fundo.', 'Efeito'),
            flip('Sombra (Drop Shadow)', 'Adiciona profundidade 3D; ajuste Difusão (Feathering) e Opacidade para parecer natural.', 'Efeito'),
            flip('Sombra de Bloco', 'Cria sombras sólidas vetoriais ideais para letreiros e serigrafia (sem degradê).', 'Efeito'),
            flip('Contorno (Contour)', 'Gera cópias concêntricas internas ou externas de uma forma ou texto (efeito adesivo).', 'Efeito'),
            flip('Mistura (Blend)', 'Cria etapas intermediárias entre dois objetos distintos.', 'Efeito'),
            flip('Envelope', 'Deforma objetos e textos usando uma grade elástica de nós.', 'Efeito'),
            flip('Copiar Propriedades de', 'Menu Editar > Copiar propriedades de... copia sombra ou preenchimento de outro objeto.', 'Produtividade'),
        ],
        'quiz' => quizPack('Quiz · PowerClip, Sombras e Efeitos', [
            q_input('Qual recurso do CorelDRAW coloca uma foto dentro de um círculo ou texto mantendo-a editável?', 'PowerClip'),
            q_mcq('Como entrar dentro de um objeto PowerClip para mover a foto interna?', ['Ctrl + clique no objeto (ou botão Editar PowerClip)', 'Apertar Delete', 'Pressionar F4', 'Exportar JPG'], 0),
            q_mcq('Para fundir suavemente a borda de uma foto com o fundo de um banner, usamos:', ['Ferramenta Transparência em modo Gradiente Linear', 'Ferramenta Faca', 'Ctrl+Q', 'Soldar'], 0),
            q_mcq('O que deixa uma Sombra Projetada mais realista e profissional?', ['Aumentar a difusão (esfumaçado) e reduzir a opacidade', 'Deixar 100% preta e dura', 'Usar 5 sombras sobrepostas', 'Desligar o contorno'], 0),
            q_mcq('Qual efeito cria uma borda branca concêntrica perfeita ao redor de um adesivo ou título?', ['Ferramenta Contorno (Contour)', 'Borracha', 'Zoom', 'Impressão em mosaico'], 0),
            q_match('Associe cada ferramenta de efeito ao seu resultado.', [
                ['PowerClip', 'Enquadrar foto dentro de forma vetorial'],
                ['Transparência Linear', 'Fusão suave da imagem com o fundo'],
                ['Sombra de Bloco', 'Sombra sólida vetorial para serigrafia/corte'],
                ['Mistura (Blend)', 'Etapas intermediárias entre dois objetos'],
            ]),
            q_mcq('Qual efeito permite curvar e distorcer um texto dentro do formato de uma bandeira ou gota?', ['Envelope', 'Conta-gotas', 'PowerTRACE', 'Régua'], 0),
            q_mcq('Para remover uma foto de dentro de um PowerClip sem apagá-la, usamos:', ['Extrair conteúdo', 'Excluir nó', 'Ctrl+Q', 'F8'], 0),
            q_mcq('O modo de mesclagem "Multiplicar" na Transparência é muito útil para:', ['Remover visualmente fundos brancos de sombras ou texturas sobre cores', 'Aumentar o peso do arquivo', 'Converter em PDF', 'Mudar o idioma'], 0),
            q_mcq('Qual atalho aplica rapidamente os mesmos efeitos/preenchimentos de outro objeto?', ['Copiar propriedades de (Menu Editar)', 'F4', 'F2', 'Ctrl+I'], 0),
        ], 'Show! Seus layouts agora têm profundidade e acabamento de agência!'),
    ],
    // MÓDULO 9 (ESPECIAL: REMOÇÃO DE FUNDO + REMOVE.BG)
    [
        'ordem' => 9,
        'titulo' => '09 · [Intermediario] Remoção de Fundo de Imagens no CorelDRAW + remove.bg',
        'desc' => '4 métodos completos para retirar fundo de imagens no CorelDRAW e fluxo ágil com remove.bg.',
        'resumo' => "Missão 9 — Remoção de Fundo de Imagens no CorelDRAW + remove.bg\n\nAtendendo a um dos pedidos mais importantes dos alunos: como tirar fundo de imagens com qualidade profissional!\n\nNeste módulo você aprende os 4 métodos:\n1. Fluxo ultrarrápido com IA via site remove.bg (https://www.remove.bg/) — ideal para pessoas, cabelos e produtos complexos: remova o fundo em segundos, baixe em PNG transparente e importe no CorelDRAW com Ctrl+I.\n2. Recorte cirúrgico no próprio CorelDRAW com Bézier/Caneta + PowerClip (ideal para garrafas, caixas e formas definidas).\n3. Corel PHOTO-PAINT (Cutout Lab e Remoção de Fundo com IA) incluso na suíte CorelDRAW.\n4. PowerTRACE marcando \"Remover cor do fundo\" para logos com fundo sólido.\n\nChecklist:\n[ ] Assistir ao vídeo oficial da CorelDRAW em PT-BR sobre remoção de fundo com IA\n[ ] Assistir aos vídeos de PHOTO-PAINT, PowerClip e remove.bg\n[ ] Abrir e testar o site https://www.remove.bg/\n[ ] Concluir Arena 09, Quiz e Prova do Módulo 9",
        'videos' => [
            vid('Vídeo 1 · Remoção de Fundo com IA e Mascaramento (Oficial PT-BR) — Créditos: CorelDRAW', 'https://www.youtube.com/embed/9VoNw0ZaocE', 'Vídeo oficial do canal CorelDRAW em Português sobre remoção de plano de fundo com IA.'),
            vid('Vídeo 2 · Remoção de Fundo no Corel PHOTO-PAINT — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/9w2aaDguVA0', 'Tutorial oficial usando Máscaras e Cutout Lab no Corel PHOTO-PAINT.'),
            vid('Vídeo 3 · Retirando o Fundo da Imagem com PowerClip — Créditos: Lenildo Brittes', 'https://www.youtube.com/embed/wvFPLBeLcDU', 'Passo a passo prático em Português usando Bézier + PowerClip dentro do CorelDRAW.'),
            vid('Vídeo 4 · Limpeza Rápida de Fotos de Produto com IA — Créditos: CorelDRAW', 'https://www.youtube.com/embed/3YWMqe269sA', 'Demonstração oficial de recorte automático de fundo em fotos de e-commerce.'),
            vid('Vídeo PT-BR · Remover Fundo com Máscara de Cor de Bitmap no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/tUIBPHfxQic', 'Remoção de fundo nativa no CorelDRAW via Máscara de Cor de Bitmap em Português do Brasil.'),
            vid('Vídeo PT-BR · Remover Fundo de Foto com Contorno e PowerClip no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/hnSaStr07sQ', 'Recorte manual preciso dentro do CorelDRAW em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Recortar uma Imagem no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/I1EC-F5Q70g', 'Recorte de imagens e bitmaps no CorelDRAW em Português do Brasil.'),
        ],
        'ref' => 'https://www.remove.bg/',
        'extra_links' => [
            ['titulo' => 'Documentação Corel PHOTO-PAINT (Recorte e Máscaras)', 'url' => $REF_COREL, 'desc' => 'Referência oficial CorelDRAW Graphics Suite PT-BR.'],
        ],
        'cards' => [
            flip('remove.bg', 'Site gratuito/online (https://www.remove.bg/) com IA para remover fundo de fotos em segundos.', 'Ferramenta Web'),
            flip('PNG Transparente', 'Formato obrigatório ao baixar do remove.bg para preservar a transparência no CorelDRAW.', 'Formato'),
            flip('Bézier + PowerClip', 'Método nativo no CorelDRAW: contorne o objeto com Bézier e coloque a foto dentro via PowerClip.', 'Método Corel'),
            flip('Corel PHOTO-PAINT', 'Editor de bitmaps da suíte CorelDRAW; abre com 1 clique no botão "Editar Bitmap".', 'Software'),
            flip('Cutout Lab (PHOTO-PAINT)', 'Laboratório de Recorte ideal para bordas complexas como cabelos e pelos.', 'Recurso'),
            flip('Máscara de Seleção IA', 'Recurso moderno do PHOTO-PAINT que detecta automaticamente o assunto principal.', 'IA'),
            flip('PowerTRACE (Remover Fundo)', 'Remove automaticamente o fundo branco sólido ao vetorizar um logotipo simples.', 'Vetorização'),
            flip('Sombra Realista Pós-Recorte', 'Após recortar uma pessoa ou produto, adicione uma elipse escura com Transparência/Desfoque no chão para integrar ao cenário.', 'Dica de Design'),
            flip('Contorno de Halo Branco', 'Se restar borda branca em uma foto recortada, ajuste o PowerClip levemente para dentro (1–2 px).', 'Acabamento'),
            flip('JPG vs PNG no Recorte', 'JPG NÃO suporta transparência (sempre coloca fundo sólido); use sempre PNG ou .CPT/.PSD.', 'Formato'),
        ],
        'quiz' => quizPack('Quiz · Remoção de Fundo (CorelDRAW + remove.bg)', [
            q_input('Ao baixar uma foto sem fundo no site remove.bg para usar no CorelDRAW, qual formato mantém o fundo transparente?', 'PNG'),
            q_mcq('Qual site externo recomendamos neste módulo para remover fundos complexos (cabelos, pessoas, produtos) com IA em segundos?', ['remove.bg (https://www.remove.bg/)', 'paint.txt', 'excel.com', 'notepad.org'], 0),
            q_mcq('Como fazer um recorte preciso e não-destrutivo diretamente dentro do CorelDRAW sem sair do programa?', ['Contornar com Bézier/Caneta + Object > PowerClip > Colocar dentro do recipiente', 'Mudar para CMYK', 'Apertar F4', 'Usar Texto de Parágrafo'], 0),
            q_mcq('Qual aplicativo da suíte CorelDRAW possui o Cutout Lab (Laboratório de Recorte) para bitmaps?', ['Corel PHOTO-PAINT', 'Corel Font Manager', 'Bloco de Notas', 'Calculadora'], 0),
            q_mcq('Por que NÃO devemos salvar uma imagem recortada em formato JPG se quisermos fundo transparente?', ['Porque JPG não suporta transparência e preenche o fundo com branco sólido', 'Porque JPG é vetorial', 'Porque JPG só abre em Mac', 'Porque apaga as cores RGB'], 0),
            q_match('Associe cada cenário ao melhor método de remoção de fundo.', [
                ['Foto de pessoa/cabelo com pressa', 'remove.bg + importar PNG'],
                ['Produto com bordas limpas no Corel', 'Contorno Bézier + PowerClip'],
                ['Edição avançada de máscara bitmap', 'Corel PHOTO-PAINT (Cutout Lab / IA)'],
                ['Logo simples com fundo branco', 'PowerTRACE (Remover cor do fundo)'],
            ]),
            q_mcq('Após importar o PNG transparente do remove.bg no CorelDRAW, qual atalho usamos?', ['Ctrl+I (Importar)', 'Ctrl+Q', 'F8', 'F12'], 0),
            q_mcq('Qual dica de Design faz uma pessoa ou produto recortado parecer realmente integrado ao novo fundo?', ['Criar uma sombra de contato suave abaixo dos pés/base do objeto', 'Aumentar o contorno para 10 mm vermelho', 'Deixar flutuando sem sombra nenhuma', 'Pixelizar a imagem'], 0),
            q_mcq('No CorelDRAW, clicar em "Editar Bitmap" na Barra de Propriedades abre a imagem diretamente no:', ['Corel PHOTO-PAINT', 'Navegador Chrome', 'PowerPoint', 'Excel'], 0),
            q_mcq('Se um recorte feito com PowerClip deixar um fiozinho do fundo antigo na borda, como corrigir?', ['Editar os nós do recipiente com F10 trazendo-os levemente para dentro', 'Apagar o CorelDRAW', 'Converter texto em curvas', 'Imprimir em mosaico'], 0),
        ], 'Sensacional! Você agora domina 4 formas profissionais de remover fundos!'),
        'prova' => provaPack('Prova · Módulo 9 — Remoção de Fundo e Composição', buildProva30([
            q_input('Qual formato de imagem deve ser baixado do remove.bg para preservar transparência (PNG)?', 'PNG'),
            q_mcq('Qual combinação nativa do CorelDRAW permite recortar uma garrafa de uma foto mantendo a foto editável dentro da máscara?', ['Contorno com Bézier + PowerClip', 'Faca + Soldar', 'Texto + Ctrl+K', 'Zoom + F4'], 0),
            q_mcq('O recurso Cutout Lab (Laboratório de Recorte) faz parte de qual programa da suíte?', ['Corel PHOTO-PAINT', 'Corel CAPTURE', 'WordPad', 'Paint'], 0),
            q_mcq('Ao usar PowerTRACE em um logo com fundo branco chapado, qual opção elimina o fundo automaticamente?', ['Remover cor do fundo', 'Escala de cinza', 'Inverter cores', 'Sangria 3 mm'], 0),
            q_mcq('Qual o papel do site https://www.remove.bg/ no fluxo de trabalho de um designer?', ['Acelerar o recorte automático de pessoas/produtos via IA para importar em PNG no CorelDRAW', 'Substituir o arquivo .cdr', 'Fechar PDF/X-4 para gráfica', 'Criar fontes OpenType'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 9 concluída com sucesso!'),
    ],
    // MÓDULO 10
    [
        'ordem' => 10,
        'titulo' => '10 · [Intermediario] PowerTRACE, Limpeza de Nós e Vetorização de Logos',
        'desc' => 'Converter JPG em vetor com PowerTRACE, desagrupar (Ctrl+U) e otimizar curvas.',
        'resumo' => "Missão 10 — PowerTRACE e Vetorização Profissional\n\nAprenda a converter bitmaps de boa resolução em vetores editáveis usando o PowerTRACE (Rastreio de Contorno > Logotipo Detalhado), desagrupar com Ctrl+U, limpar fragmentos e reduzir excesso de nós com F10 — e saiba identificar quando redesenhar manualmente na Bézier é melhor.\n\nChecklist:\n[ ] Assistir aos vídeos oficiais de PowerTRACE e Conversão JPG para Vetor\n[ ] Ler o Guia PDF do Módulo 10\n[ ] Concluir a Arena 10 e o Quiz do Módulo 10",
        'videos' => [
            vid('Vídeo 1 · Como Converter JPG em Vetor no CorelDRAW — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/RHjLQO251Fg', 'Guia oficial completo usando PowerTRACE passo a passo.'),
            vid('Vídeo 2 · Converter Raster em Vetor Monocromático — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/eVN9_8j6g4k', 'Ideal para logotipos de 1 cor, carimbos, laser e serigrafia.'),
            vid('Vídeo 3 · Converter Bitmaps em Vetores com IA — Créditos: CorelDRAW', 'https://www.youtube.com/embed/ykhgvxUba3I', 'Melhorando imagens antes do rastreio com recursos de IA.'),
            vid('Vídeo PT-BR · Como Usar Rastrear Bitmap (PowerTRACE) no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/OeLQ9BZjEWE', 'Vetorização automática com PowerTRACE explicada em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Refazer (Vetorizar) um Logotipo no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/OiWzV5Hsr3o', 'Redesenho e vetorização manual limpa de logotipo em Português do Brasil.'),
            vid('Vídeo PT-BR · Redesenhar um Logotipo no CorelDRAW de Modo Fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/pnKdg77B_8E', 'Técnica prática de vetorização limpa de logotipo em Português do Brasil.'),
            vid('Vídeo PT-BR · Logo Pixelado vs. Profissional: Como Resolver Rápido — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/PmcJke5qmUo', 'Convertendo logo pixelado em vetor profissional em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('PowerTRACE', 'Motor de rastreio automático que converte bitmaps em curvas vetoriais.', 'Ferramenta'),
            flip('Logotipo Detalhado', 'Predefinição do Rastreio de Contorno ideal para marcas, ícones e cliparts.', 'PowerTRACE'),
            flip('Ctrl+U', 'Desagrupa o resultado do PowerTRACE para editar ou apagar peças isoladas.', 'Atalho'),
            flip('Reduzir Nós', 'Controle na Barra de Propriedades (F10) que simplifica curvas serrilhadas.', 'Limpeza'),
            flip('Remover Cor do Fundo', 'Caixa no PowerTRACE que já apaga o fundo branco/sólido ao vetorizar.', 'PowerTRACE'),
            flip('Upsampling / IA', 'Aumenta a nitidez de uma imagem pequena antes de aplicar o PowerTRACE.', 'Pré-tratamento'),
            flip('Mesclar Cores', 'No PowerTRACE, reduz tons parecidos para evitar dezenas de objetos quase iguais.', 'PowerTRACE'),
            flip('Quando Redesenhar Manualmente', 'Fotos muito pequenas, borradas ou com degradês complexos ficam melhores na Bézier.', 'Critério'),
            flip('F4 após Rastreio', 'Ajuda a localizar sobras invisíveis perdidas fora da página.', 'Dica'),
            flip('Agrupar Final (Ctrl+G)', 'Após limpar o vetor rastreado, agrupe tudo para não perder peças.', 'Fluxo'),
        ],
        'quiz' => quizPack('Quiz · PowerTRACE e Vetorização Limpa', [
            q_mcq('Qual recurso converte automaticamente um logotipo JPG nítido em vetor no CorelDRAW?', ['PowerTRACE (Rastreio de Contorno)', 'PowerClip', 'Impressão Mesclada', 'Tabela'], 0),
            q_input('Qual atalho desagrupa o vetor gerado pelo PowerTRACE para limpar partes indesejadas?', 'Ctrl+U'),
            q_mcq('Quando o cliente envia uma imagem minúscula e borrada (100x100 px), qual a melhor escolha?', ['Redesenhar manualmente com Bézier e formas geométricas', 'Usar PowerTRACE com 500 cores', 'Entregar borrado', 'Salvar em TXT'], 0),
            q_mcq('Na Barra de Propriedades da Ferramenta Forma (F10), qual opção limpa pontos extras mantendo o formato?', ['Reduzir nós', 'Aumentar página', 'Converter em bitmap', 'Zoom'], 0),
            q_mcq('Para evitar ter que apagar o fundo branco peça por peça após o PowerTRACE, marcamos:', ['Remover cor do fundo', 'Adicionar borda', 'Espelhar', 'Inverter'], 0),
            q_match('Associe a ação ao resultado no PowerTRACE.', [
                ['Logotipo Detalhado', 'Melhor preset para marcas e ícones'],
                ['Ctrl+U', 'Desagrupar peças após o rastreio'],
                ['Reduzir nós', 'Suavizar curvas com excesso de pontos'],
                ['Ctrl+G', 'Agrupar vetor limpo no final'],
            ]),
            q_mcq('Qual opção dentro do PowerTRACE ajuda a juntar tons quase idênticos de azul em uma única cor?', ['Mesclar cores / Reduzir número de cores', 'Aumentar suavidade para 0', 'Deletar tudo', 'Converter para CMYK depois'], 0),
            q_mcq('Por que arquivos com excesso de nós são ruins para plotters de recorte e laser?', ['Porque a lâmina treme, demora mais e pode rasgar o vinil', 'Porque ficam bonitos demais', 'Porque usam RGB', 'Não faz diferença'], 0),
            q_mcq('O recurso Upsampling com IA antes do PowerTRACE serve para:', ['Melhorar a definição de bitmaps de baixa resolução antes de rastrear', 'Apagar fontes', 'Exportar áudio', 'Bloquear camadas'], 0),
            q_mcq('Um vetor rastreado ainda pode ter suas cores trocadas na paleta?', ['Sim, após desagrupar (Ctrl+U) cada objeto recebe qualquer cor vetorial', 'Não, vira imagem travada', 'Só em preto e branco', 'Apenas no Photoshop'], 0),
        ], 'Excelente! Você agora sabe extrair vetores limpos de bitmaps!'),
    ],
    // MÓDULO 11
    [
        'ordem' => 11,
        'titulo' => '11 · [Avancado] Projeto Prático Completo: Vetorizando o Ursinho do Zero',
        'desc' => 'Ilustração completa de personagem em camadas com elipses, rotação, ordenação e brilho.',
        'resumo' => "Missão 11 — Projeto Prático Completo: Desenhando o Ursinho\n\nColocando tudo em prática! Na Aula 09 do Prof. Elias, construímos o Ursinho completo do zero: orelhas duplas, cabeça, focinho, olhos com brilho, corpo, patas com redução de nós e ordenação de camadas.\n\nChecklist:\n[ ] Assistir à Aula 09 do Prof. Elias e ao vídeo complementar de Ilustração\n[ ] Ler o Guia PDF do Módulo 11\n[ ] Concluir a Arena 11, Quiz e Prova do Módulo 11",
        'videos' => [
            vid('Vídeo Principal · Aula 09: Desenhando o Ursinho (Prof. Elias)', 'https://drive.google.com/file/d/1KlwjkOa2Lt_vPPHK7AKWnHHGzp24lLjF/preview', 'Projeto prático completo conduzido pelo Prof. Elias Gomes vetorizando o Ursinho.'),
            vid('Vídeo Complementar · Técnicas de Ilustração Vetorial Parte 2 — Créditos: CorelDRAW', 'https://www.youtube.com/embed/ktMzv-GxWAU', 'Técnicas oficiais de ilustração avançada, luz, sombra e acabamento.'),
            vid('Vídeo PT-BR · Projeto Prático Complementar: Ilustração Vetorial e Pintura do Zero — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Q_aI0D5Gqro', 'Prática complementar de desenho vetorial e preenchimento no CorelDRAW em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('2º Clique no Objeto', 'Ativa as alças de rotação e inclinação para posicionar orelhas e braços.', 'Atalho visual'),
            flip('Espelhar Horizontalmente', 'Cria rapidamente a orelha, olho ou pata oposta com simetria perfeita.', 'Barra de Propriedades'),
            flip('Ctrl+PageUp / PageDown', 'Coloca a cabeça à frente do corpo e as orelhas atrás da cabeça.', 'Camadas'),
            flip('Brilho nos Olhos', 'Pequenas elipses brancas sem contorno dão vida imediata a qualquer mascote.', 'Ilustração'),
            flip('Orelha em 2 Camadas', 'Forma externa marrom + forma interna bege cria profundidade limpa e editável.', 'Modelagem'),
            flip('F10 + Reduzir Nós', 'Limpa pontos extras nas curvas das patas e barriga.', 'Acabamento'),
            flip('Conta-gotas no Mascote', 'Captura exatamente os tons de pelo, focinho e sombra da referência.', 'Cores'),
            flip('Remover Contorno (X)', 'Estilo flat/moderno: retire contornos pretos pesados quando a paleta já dá contraste.', 'Design'),
            flip('Desbloquear Referência', 'Ao finalizar, desbloqueie e remova a imagem bitmap original.', 'Limpeza'),
            flip('Ctrl+G (Agrupar)', 'Agrupe todo o personagem para mover e escalar sem desmontar.', 'Finalização'),
        ],
        'quiz' => quizPack('Quiz · Ilustração de Personagem (Ursinho)', [
            q_mcq('Como ativar rapidamente o modo de rotação em uma elipse já selecionada?', ['Clicar mais uma vez no centro (X) do objeto', 'Apertar F8', 'Pressionar Delete', 'Clicar com botão direito na paleta'], 0),
            q_input('Qual atalho traz a cabeça do ursinho um nível para frente sobre o corpo?', 'Ctrl+PageUp'),
            q_mcq('Qual o melhor método para fazer as duas orelhas do ursinho perfeitamente simétricas?', ['Criar uma, duplicar (+ ou Ctrl+D) e usar Espelhar Horizontalmente', 'Desenhar à mão livre duas vezes', 'Usar PowerTRACE', 'Converter em bitmap'], 0),
            q_mcq('O que dá expressão e "vida" instantânea aos olhos de um personagem vetorial?', ['Pequenos pontos/elipses de brilho branco sem contorno', 'Contorno de 10 mm', 'Texto de parágrafo', 'Sangria de 3 mm'], 0),
            q_mcq('Na Aula 09, qual ferramenta é usada para limpar excesso de pontos nas curvas das patas?', ['Reduzir nós na Barra de Propriedades (F10)', 'F6', 'Ctrl+I', 'Mudar maiúsculas'], 0),
            q_match('Associe a parte do Ursinho à técnica usada.', [
                ['Orelhas inclinadas', '2º clique no objeto para rotacionar'],
                ['Cabeça sobre o corpo', 'Ordenação (Ctrl+PageUp / PageDown)'],
                ['Lado esquerdo e direito iguais', 'Duplicar + Espelhar Horizontalmente'],
                ['Finalização', 'Remover referência + Agrupar (Ctrl+G)'],
            ]),
            q_mcq('Por que construir a orelha com duas formas (marrom externa + bege interna)?', ['Permite editar e recolorir cada parte de forma independente e limpa', 'Trava o arquivo', 'Impede exportar PNG', 'Aumenta o serrilhado'], 0),
            q_mcq('Ao concluir a vetorização sobre um bitmap bloqueado, devemos:', ['Desbloquear e remover o bitmap para entregar apenas o vetor puro', 'Deixar o bitmap por cima', 'Converter o vetor em TXT', 'Apagar o vetor'], 0),
            q_mcq('Qual vantagem de agrupar (Ctrl+G) o ursinho no final?', ['Mover, redimensionar e copiar o mascote inteiro sem perder olhos ou nariz', 'Converter em CMYK', 'Apagar o fundo', 'Abrir a internet'], 0),
            q_mcq('Se quiser usar o ursinho em fundo transparente em um post, exportamos como:', ['PNG com transparência (Ctrl+E)', 'JPG com fundo branco', 'BMP 1-bit', 'DOCX'], 0),
        ], 'Incrível! Seu Ursinho vetorial está pronto para portfólio!'),
        'prova' => provaPack('Prova · Módulo 11 — Projeto Avançado (Ursinho)', buildProva30([
            q_mcq('Na Aula 09, como inclinamos facilmente uma elipse para formar a orelha do ursinho?', ['Clicando novamente no centro do objeto selecionado para exibir as alças de rotação', 'Pressionando F8', 'Com Ctrl+I', 'Com F4'], 0),
            q_input('Qual atalho sobe um objeto um nível na ordem de empilhamento (Ctrl+PageUp)?', 'Ctrl+PageUp'),
            q_mcq('Qual ferramenta limpa nós redundantes nas curvas das patas?', ['Reduzir nós (Ferramenta Forma F10)', 'F7', 'Ctrl+E', 'PowerClip'], 0),
            q_mcq('Para garantir simetria exata entre o braço esquerdo e direito do mascote:', ['Duplicar e aplicar Espelhar Horizontalmente', 'Usar Borracha', 'Converter em bitmap', 'Usar Impressão em mosaico'], 0),
            q_mcq('Qual a última etapa antes de salvar o arquivo mestre do mascote?', ['Desbloquear e remover a imagem de referência e agrupar (Ctrl+G) o vetor final', 'Deixar a foto original por cima', 'Transformar em texto', 'Deletar todas as cores'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'Prova do Módulo 11 concluída com sucesso!'),
    ],
    // MÓDULO 12
    [
        'ordem' => 12,
        'titulo' => '12 · [Avancado] Design Gráfico na Prática: Identidade Visual, Logos e Redes Sociais',
        'desc' => 'Princípios de Design (contraste, grid, espaço negativo), criação de logo e templates para Instagram.',
        'resumo' => "Missão 12 — Design Gráfico na Prática: Logos e Redes Sociais\n\nAgora você pensa como Designer Gráfico e Diretor de Arte! Aprenda a criar logotipos profissionais com Stefan Lindblad (canal oficial CorelDRAW), montar templates reutilizáveis para Instagram (1080x1080 e 1080x1350 px em RGB) e aplicar contraste, grid e espaço negativo.\n\nChecklist:\n[ ] Assistir aos vídeos oficiais de Criação de Logo, Template Instagram e Pôster\n[ ] Ler o Guia PDF do Módulo 12\n[ ] Concluir a Arena 12 e o Quiz do Módulo 12",
        'videos' => [
            vid('Vídeo 1 · Como Criar seu Próprio Logo no CorelDRAW — Créditos: CorelDRAW (Stefan Lindblad)', 'https://www.youtube.com/embed/7CKEIXVT4Ac', 'Aula completa oficial do ilustrador Stefan Lindblad sobre criação de logotipos.'),
            vid('Vídeo 2 · Criando Template para Instagram no CorelDRAW — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/v2abr_iP8lI', 'Configuração de medidas em pixels, RGB e layout para redes sociais.'),
            vid('Vídeo 3 · Criando um Pôster de Impacto — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/yfvReux7n2I', 'Composição, hierarquia visual e contraste em peças promocionais.'),
            vid('Vídeo PT-BR · Como Criar um Manual de Identidade Visual (Manual de Marca) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/PAi1hmVAgP8', 'Estruturação completa de manual de marca no CorelDRAW em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Criar um Logotipo no CorelDRAW (Passo a Passo) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/oc0O_saHIlk', 'Projeto completo de logotipo do zero no CorelDRAW em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Criar Post para Instagram no CorelDRAW Fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/839ESKizJ4U', 'Aula gratuita e completa em Português do Brasil sobre criação de post para redes sociais no CorelDRAW.'),
            vid('Vídeo PT-BR · Criar Posts e Stories Profissionais para Instagram no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ZkcNXjDrxlw', 'Aula prática de social media no CorelDRAW em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('Espaço Negativo (Respiro)', 'Áreas vazias intencionais que valorizam a marca e facilitam a leitura.', 'Design'),
            flip('Contraste Visual', 'Diferença clara de cor, tamanho ou peso entre fundo, título e texto.', 'Design'),
            flip('Grid (Grade)', 'Linhas-guia que garantem alinhamento consistente entre todos os elementos.', 'Design'),
            flip('Feed Instagram (Retrato)', '1080 x 1350 px (proporção 4:5) em RGB — ocupa mais espaço na tela do celular.', 'Redes Sociais'),
            flip('Story / Reels Capa', '1080 x 1920 px (9:16) em RGB — respeite margens superior/inferior.', 'Redes Sociais'),
            flip('SVG para Web', 'Formato vetorial escalável ideal para logos e ícones em sites responsivos.', 'Exportação'),
            flip('Proporção Áurea / Simplicidade', 'Bons logos funcionam bem tanto grandes quanto reduzidos em um ícone de app.', 'Branding'),
            flip('Versões do Logo', 'Entregue versão principal, monocromática (preta/branca) e ícone reduzido.', 'Branding'),
            flip('Alinhamento à Grade de Pixels', 'Evita bordas borradas ao exportar ícones e banners digitais.', 'Web'),
            flip('Proximidade', 'Agrupe informações relacionadas (ex: ícone + telefone) para leitura rápida.', 'Design'),
        ],
        'quiz' => quizPack('Quiz · Identidade Visual e Redes Sociais', [
            q_input('Qual modo de cor é usado em artes para Instagram, Facebook e sites?', 'RGB'),
            q_mcq('Qual a medida em pixels mais recomendada hoje para posts verticais de feed no Instagram (proporção 4:5)?', ['1080 x 1350 px', '100 x 100 px', '5000 x 500 px', '90 x 50 mm'], 0),
            q_mcq('Por que designers deixam "espaço negativo" (margens livres) ao redor de títulos e logos?', ['Para dar respiro visual, elegância e facilitar a leitura', 'Porque acabou a tinta', 'Por bug do software', 'Para diminuir a resolução'], 0),
            q_input('Qual formato vetorial exportado pelo CorelDRAW é padrão nativo em sites para logos e ícones?', 'SVG'),
            q_mcq('Qual teste todo logotipo profissional precisa passar antes de ser aprovado?', ['Funcionar legível tanto em tamanho gigante quanto reduzido em um ícone pequeno', 'Ter 15 cores diferentes', 'Ter texto de 5 linhas dentro', 'Só funcionar em RGB'], 0),
            q_match('Associe o princípio de Design ao seu objetivo.', [
                ['Contraste', 'Destacar o título principal do fundo'],
                ['Proximidade', 'Agrupar elementos relacionados'],
                ['Alinhamento (Grid)', 'Organizar visualmente blocos e colunas'],
                ['Espaço Negativo', 'Respiro para não poluir a arte'],
            ]),
            q_mcq('Qual medida em pixels corresponde ao formato Story / Reels (9:16)?', ['1080 x 1920 px', '1080 x 1080 px', '800 x 600 px', '210 x 297 mm'], 0),
            q_mcq('Ao entregar uma identidade visual ao cliente, quais variações do logotipo são recomendadas?', ['Principal colorida + versão positiva (preta) + negativa (branca)', 'Apenas um print no WhatsApp', 'Somente versão em baixa resolução', 'Apenas arquivo .txt'], 0),
            q_mcq('Num post promocional, qual elemento deve ter o maior peso visual?', ['A chamada/oferta principal (Headline)', 'O rodapé com endereço', 'A borda decorativa', 'O número da página'], 0),
            q_mcq('Para criar linhas-guia rápidas no CorelDRAW, podemos:', ['Arrastar a partir das réguas superior e lateral', 'Apertar Delete', 'Usar a Borracha', 'Mudar para CMYK'], 0),
        ], 'Brilhante! Você domina a criação de marcas e peças digitais!'),
    ],
    // MÓDULO 13
    [
        'ordem' => 13,
        'titulo' => '13 · [Avancado] Produção Gráfica: Cartões, Flyers, Papelaria e Dados Variáveis',
        'desc' => 'Medidas gráficas em mm, área de segurança, cartão de visitas, flyer de negócios e Impressão Mesclada.',
        'resumo' => "Missão 13 — Produção Gráfica: Cartões, Flyers e Papelaria\n\nHora de produzir peças reais para clientes locais e empresas! Configure documentos em milímetros (cartão 90x50 mm, flyer A5/A4), respeite a margem de segurança de 3 a 5 mm para a guilhotina, use preto puro K:100 em textos pequenos e automatize crachás/certificados com Impressão Mesclada.\n\nChecklist:\n[ ] Assistir aos vídeos de Cartão de Visita, Flyer de Negócios e Dados Variáveis\n[ ] Ler o Guia PDF do Módulo 13\n[ ] Concluir a Arena 13 e o Quiz do Módulo 13",
        'videos' => [
            vid('Vídeo 1 · Criando um Cartão de Visitas Profissional — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/caJbQ96drsI', 'Configuração, layout frente/verso e preparação para gráfica.'),
            vid('Vídeo 2 · Criando um Flyer de Negócios no CorelDRAW — Créditos: Clube do Design', 'https://www.youtube.com/embed/FINJQjLAN9o', 'Aula completa em Português construindo um flyer comercial do zero.'),
            vid('Vídeo 3 · Impressão com Dados Variáveis (Print Merge) — Créditos: Corel Discovery Center', 'https://www.youtube.com/embed/zh0t6zMH1sQ', 'Como gerar centenas de crachás, convites ou certificados automaticamente.'),
            vid('Vídeo PT-BR · Como Criar um Cartão de Visitas no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/axP9I23OBrE', 'Montagem de cartão de visitas no CorelDRAW em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Montar um Cartão de Visitas Duplo no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/d-slu_yzsFE', 'Projeto de cartão dobrável/duplo no CorelDRAW em Português do Brasil.'),
            vid('Vídeo PT-BR · Impressão Mesclada: Números Sequenciais Automáticos — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/bZ1i6T8f-nQ', 'Dados variáveis numéricos para talões, rifas e ingressos em Português do Brasil.'),
            vid('Vídeo PT-BR · Impressão Mesclada: Nomes em Certificados Automaticamente — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/-GCdqCeD658', 'Dados variáveis com lista de nomes em certificados em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('Unidade em Gráfica', 'Trabalhe sempre em Milímetros (mm) ou Centímetros (cm), nunca em pixels.', 'Gráfica'),
            flip('Cartão de Visita Padrão', '90 x 50 mm (tamanho final aproximado 88 x 48 mm após refilamento).', 'Medidas'),
            flip('Margem de Segurança', 'Mantenha textos e logos a pelo menos 3 a 5 mm para dentro da linha de corte.', 'Gráfica'),
            flip('Frente e Verso no Corel', 'Use Página 1 (Frente) e Página 2 (Verso) no mesmo arquivo .cdr.', 'Organização'),
            flip('Preto Puro K:100', 'C:0 M:0 Y:0 K:100 evita borrão de registro em textos pequenos de 7–9 pt.', 'Gráfica'),
            flip('Preto Calçado (Áreas Grandes)', 'C:30 M:30 Y:30 K:100 deixa grandes fundos pretos mais intensos na impressão.', 'Gráfica'),
            flip('Impressão Mesclada', 'Importa CSV/Excel para gerar crachás, boletos ou certificados em lote.', 'Automação'),
            flip('Flyer A5', '148 x 210 mm — formato popular e econômico para panfletos.', 'Medidas'),
            flip('Folha A4', '210 x 297 mm — padrão para timbrados, certificados e cartazes.', 'Medidas'),
            flip('Duplo Clique na Ferramenta Retângulo', 'Cria instantaneamente um retângulo do tamanho exato da página atual!', 'Truque Pro'),
        ],
        'quiz' => quizPack('Quiz · Produção Gráfica e Papelaria', [
            q_mcq('Qual unidade de medida deve ser usada ao criar cartões de visita e flyers para gráfica?', ['Milímetros (mm) ou Centímetros (cm)', 'Pixels (px)', 'Segundos', 'Bits'], 0),
            q_mcq('Qual a medida padrão comercial de um cartão de visitas no Brasil?', ['90 x 50 mm', '1080 x 1080 px', '500 x 500 mm', '10 x 10 mm'], 0),
            q_mcq('A que distância mínima da borda de corte devemos manter textos e logotipos importantes?', ['3 a 5 mm para dentro (margem de segurança)', '0 mm encostado na linha', '40 mm', 'Não precisa margem'], 0),
            q_mcq('Qual recurso do CorelDRAW lê uma planilha CSV para gerar 300 crachás com nomes diferentes automaticamente?', ['Impressão Mesclada (Print Merge)', 'PowerClip', 'Borracha', 'Conta-gotas'], 0),
            q_mcq('O que acontece ao dar DUPLO CLIQUE no ícone da Ferramenta Retângulo (F6) na Caixa de Ferramentas?', ['Cria um retângulo exatamente do tamanho da página', 'Fecha o CorelDRAW', 'Apaga tudo', 'Muda para RGB'], 0),
            q_match('Associe a medida/conceito ao seu uso gráfico.', [
                ['90 x 50 mm', 'Cartão de visitas padrão'],
                ['210 x 297 mm', 'Folha A4'],
                ['148 x 210 mm', 'Flyer A5'],
                ['C:0 M:0 Y:0 K:100', 'Preto puro para textos pequenos'],
            ]),
            q_mcq('Por que NÃO usar preto com 4 cores (C:100 M:100 Y:100 K:100) em textos miúdos de 8pt?', ['Porque qualquer microdesvio na máquina de impressão borra as letras e excesso de tinta rasga o papel', 'Porque fica transparente', 'Porque não imprime preto', 'Porque muda para SVG'], 0),
            q_mcq('Onde organizamos a Frente e o Verso de um cartão de visita no mesmo arquivo .cdr?', ['Página 1 (Frente) e Página 2 (Verso)', 'Em dois arquivos .txt', 'Tudo empilhado no mesmo lugar', 'Fora da página'], 0),
            q_mcq('Para alinhar rapidamente o fundo colorido à área exata da página antes de expandir a sangria, qual truque ajuda?', ['Duplo clique na Ferramenta Retângulo', 'F8', 'F2', 'Ctrl+K'], 0),
            q_mcq('Em um flyer comercial, qual informação nunca pode faltar com boa legibilidade?', ['Oferta/serviço claro + contato/CTA + hierarquia visual', 'Apenas uma imagem sem texto', 'Texto em 4pt cinza claro', '10 fontes diferentes'], 0),
        ], 'Excelente! Você está pronto para atender clientes de gráfica e papelaria!'),
    ],
    // MÓDULO 14
    [
        'ordem' => 14,
        'titulo' => '14 · [Avancado] Fechamento de Arquivo, Pré-Impressão (CMYK, Sangria, PDF/X) e Portfólio',
        'desc' => 'Checklist completo de Pré-Voo (Preflight): sangria 3 mm, Ctrl+Q, 300 dpi, PDF/X-4, PNG/SVG e portfólio.',
        'resumo' => "Missão 14 — Fechamento de Arquivo, Pré-Impressão e Portfólio\n\nFechando com chave de ouro os 14 módulos! Aprenda o protocolo profissional de fechamento para gráfica (CMYK, sangria de 3 mm, textos em curvas Ctrl+Q, bitmaps a 300 dpi, Publicar em PDF/X) e exportação multi-canal para web (RGB, PNG transparente e SVG via Ctrl+E).\n\nChecklist Final:\n[ ] Assistir ao Guia Definitivo de Fechamento para Gráfica (PT-BR) e vídeos oficiais\n[ ] Ler o Guia PDF do Módulo 14\n[ ] Vencer o Boss Final na Arena 14\n[ ] Concluir o Quiz e a Prova Final do curso",
        'videos' => [
            vid('Vídeo 1 · Como Fechar PDF para Gráfica no CorelDRAW (Guia Definitivo) — Créditos: Design de Conversão', 'https://www.youtube.com/embed/CoPJN5r2hxA', 'Aula completa em Português sobre fechamento de PDF gráfico sem erros.'),
            vid('Vídeo 2 · Preparando Designs para Impressão — Créditos: CorelDRAW', 'https://www.youtube.com/embed/VKl3-KFWKuI', 'Checklist oficial de pré-impressão no CorelDRAW.'),
            vid('Vídeo 3 · Pré-Impressão PDF/X-4 — Créditos: CorelDRAW', 'https://www.youtube.com/embed/SzatLNAjFCo', 'Padrão profissional PDF/X-4 mantendo transparências e cores fiéis.'),
            vid('Vídeo 4 · Exportando Múltiplos Arquivos ao Mesmo Tempo — Créditos: CorelDRAW', 'https://www.youtube.com/embed/y-AAmVmv0as', 'Docker Exportar para entregar PNG, SVG e JPG em lote para portfólio e web.'),
            vid('Vídeo PT-BR · Como Salvar e Exportar JPG, PNG e PDF no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/d8hFCK3otpY', 'Exportação para formatos finais em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Exportar Vários Arquivos de uma Vez no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/NWLqRzMADfQ', 'Exportação em lote e múltiplas páginas em Português do Brasil.'),
            vid('Vídeo PT-BR · Como Fechar um Arquivo para a Gráfica Passo a Passo — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/J7JgwUJGYas', 'Pré-impressão e fechamento de arquivo gráfico em Português do Brasil.'),
            vid('Vídeo PT-BR · O que é DPI e Resolução no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/_ndCXzzDbNQ', 'Controle de DPI e resolução para impressão e digital em Português do Brasil.'),
            vid('Vídeo PT-BR · Importância do Portfólio para Designer — Onde Fazer? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/6IrDVDxPWSE', 'Como estruturar e publicar seu portfólio de design em Português do Brasil.'),
        ],
        'ref' => $REF_COREL,
        'cards' => [
            flip('Sangria (Bleed)', 'Extensão de 3 mm além da linha de corte para evitar filetes brancos na guilhotina.', 'Gráfica'),
            flip('Ctrl+Q no Fechamento', 'Converte todas as fontes em curvas na cópia final para não faltar fonte na gráfica.', 'Fechamento'),
            flip('300 dpi', 'Resolução obrigatória para fotos e efeitos rasterizados em impressão de qualidade.', 'Gráfica'),
            flip('PDF/X-1a / PDF/X-4', 'Padrões internacionais de PDF gráfico que travam fontes, cores CMYK e sangria.', 'Entrega'),
            flip('Ctrl+E (Exportar)', 'Exporta versões para web e redes sociais (PNG transparente, JPG, SVG).', 'Atalho'),
            flip('PNG Transparente', 'Entrega ideal de logos, ursinhos e recortes sobre qualquer fundo digital.', 'Web'),
            flip('SVG', 'Vetor escalável para sites e aplicativos.', 'Web'),
            flip('Rasterizar Efeitos Pesados', 'Converter sombras/transparências complexas em bitmap CMYK 300 dpi evita erros no RIP da gráfica.', 'Truque Pro'),
            flip('Cópia Mestre .CDR', 'Sempre guarde o .cdr original com textos editáveis antes de converter em curvas!', 'Boas práticas'),
            flip('Portfólio Profissional', 'Apresente seus projetos (Ursinho, Logo, Cartão, Flyer) em mockups limpos e organizados.', 'Carreira'),
        ],
        'quiz' => quizPack('Quiz · Fechamento de Arquivo e Portfólio', [
            q_mcq('Qual padrão de cores deve ser conferido antes de fechar um PDF para gráfica?', ['CMYK', 'RGB', 'HEX', 'HSV'], 0),
            q_input('Qual atalho exporta uma arte para PNG, JPG ou SVG no CorelDRAW?', 'Ctrl+E'),
            q_input('Qual atalho converte textos em curvas na cópia de fechamento para gráfica?', 'Ctrl+Q'),
            q_mcq('O que é sangria (bleed) no fechamento gráfico?', ['Margem de segurança de ~3 mm além da linha de corte para evitar bordas brancas', 'Erro de memória', 'Tipo de fonte', 'Filtro de zoom'], 0),
            q_mcq('Qual resolução padrão para bitmaps dentro de flyers e cartões impressos?', ['300 dpi', '72 dpi', '15 dpi', '10 dpi'], 0),
            q_match('Associe cada formato ao seu uso profissional.', [
                ['PDF/X-4', 'Entrega vetorial fechada para gráfica'],
                ['PNG Transparente', 'Imagem web sem fundo branco'],
                ['SVG', 'Vetor responsivo para sites'],
                ['.CDR Mestre', 'Arquivo editável guardado no portfólio'],
            ]),
            q_mcq('Por que devemos salvar uma cópia antes de converter todos os textos em curvas?', ['Para poder editar textos futuramente no .cdr original sem redigitar tudo', 'Porque Ctrl+Q apaga o HD', 'Porque PNG não abre', 'Não precisa'], 0),
            q_mcq('Para entregar o Ursinho ou um Logo sem fundo branco para o cliente usar no Instagram, exportamos em:', ['PNG com transparência', 'TXT', 'BMP 1-bit', 'WAV'], 0),
            q_mcq('Qual o benefício do Docker Exportar no CorelDRAW?', ['Exportar múltiplos objetos e formatos (PNG, SVG, JPG) em lote com 1 clique', 'Desinstalar fontes', 'Criar vídeos', 'Compilar PHP'], 0),
            q_mcq('Qual conjunto resume o fechamento perfeito para gráfica?', ['CMYK + 300 dpi + Sangria 3 mm + Textos em curvas (Ctrl+Q) + PDF/X', 'RGB + 72 dpi + sem sangria', 'Print de tela no Word', 'Apenas JPG'], 0),
        ], 'Parabéns!! Você concluiu todos os 14 módulos do curso CorelDRAW em Missão!'),
        'prova' => provaPack('Prova Final · CorelDRAW em Missão (Módulo 14)', buildProva30([
            q_input('Qual atalho abre a janela Exportar para PNG/JPG/SVG (Ctrl+E)?', 'Ctrl+E'),
            q_input('Qual atalho converte textos em curvas no fechamento gráfico (Ctrl+Q)?', 'Ctrl+Q'),
            q_mcq('Qual conjunto de passos garante um fechamento profissional para gráfica?', ['Conferir CMYK, aplicar sangria 3 mm, garantir 300 dpi e converter textos em curvas (Ctrl+Q)', 'Usar RGB e 72 dpi', 'Enviar sem sangria em GIF', 'Mandar print de tela'], 0),
            q_mcq('Para remover o fundo de uma foto complexa rapidamente via web e importar com transparência no CorelDRAW, qual fluxo usamos?', ['remove.bg -> baixar PNG transparente -> Ctrl+I no CorelDRAW', 'Salvar como TXT', 'Converter em 10 dpi', 'Usar apenas F4'], 0),
            q_mcq('Ao longo dos 14 módulos deste curso, você dominou qual ambiente e área?', ['CorelDRAW Graphics Suite (2021–2024 PT-BR) + Design Gráfico completo', 'Apenas Bloco de Notas', 'Somente planilhas', 'AutoCAD 2000'], 0),
        ], $corelGeneralBank), $PROVA_INTRO, 'PARABÉNS!! Você concluiu a Prova Final do curso CorelDRAW em Missão!'),
    ],
];

foreach ($modulesData as $m) {
    $aulaId = upsertAula($cursoId, $m['ordem'], $m['titulo'], $m['desc']);
    $ord = 1;
    $keptTitles = [];

    $tResumo = 'Resumo da missão';
    $keptTitles[] = $tResumo;
    upsertConteudo($aulaId, $tResumo, 'texto', $m['resumo'], null, $m['desc'], $ord++, 0);

    foreach ($m['videos'] as $v) {
        $keptTitles[] = $v['titulo'];
        upsertConteudo($aulaId, $v['titulo'], 'video', $v['url'], null, $v['desc'], $ord++, 0);
    }

    $pdfPath = sprintf('cursos/coreldraw/modulo-%02d.pdf', $m['ordem']);
    $tPdf = 'Guia · ' . preg_replace('/^\d+\s*·\s*\[[^\]]+\]\s*/', '', $m['titulo']);
    $keptTitles[] = $tPdf;
    upsertConteudo($aulaId, $tPdf, 'pdf', null, $pdfPath, 'Material de apoio em PDF (CorelDRAW 2021–2024 PT-BR).', $ord++, 1);

    $deck = [
        'kind' => 'flip_deck',
        'titulo' => 'Cards · ' . preg_replace('/^\d+\s*·\s*\[[^\]]+\]\s*/', '', $m['titulo']),
        'hint' => 'Clique no card para virar.',
        'memo' => $MEMO,
        'cards' => $m['cards'],
    ];
    $keptTitles[] = $deck['titulo'];
    upsertConteudo($aulaId, $deck['titulo'], 'texto', json_encode($deck, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Baralho interativo de memorização.', $ord++, 0);

    $tArena = sprintf('Arena %02d · Desafio Interativo CorelDRAW', $m['ordem']);
    $keptTitles[] = $tArena;
    upsertConteudo($aulaId, $tArena, 'link', '/arena-corel/index.php?modulo=' . $m['ordem'], null, 'Arena interativa com laboratório visual, XP, carinhas e estrelas ⭐.', $ord++, 0);

    $tRef = ($m['ordem'] === 9) ? 'Ferramenta Web · remove.bg (Remover Fundo)' : 'Referencia oficial';
    $refDesc = ($m['ordem'] === 9)
        ? 'Site oficial remove.bg para remover fundo de imagens com IA e baixar PNG transparente.'
        : 'Documentação oficial do CorelDRAW em Português (PT-BR).';
    $keptTitles[] = $tRef;
    upsertConteudo($aulaId, $tRef, 'link', $m['ref'], null, $refDesc, $ord++, 0);

    if (!empty($m['extra_links'])) {
        foreach ($m['extra_links'] as $el) {
            $keptTitles[] = $el['titulo'];
            upsertConteudo($aulaId, $el['titulo'], 'link', $el['url'], null, $el['desc'], $ord++, 0);
        }
    }

    $keptTitles[] = $m['quiz']['titulo'];
    upsertConteudo($aulaId, $m['quiz']['titulo'], 'quiz', json_encode($m['quiz'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Quiz interativo de fixação.', $ord++, 0);

    if (!empty($m['prova'])) {
        $keptTitles[] = $m['prova']['titulo'];
        upsertConteudo($aulaId, $m['prova']['titulo'], 'prova', json_encode($m['prova'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Prova objetiva do módulo (anti-fraude ativo).', $ord++, 0);
    }

    // Remove conteúdos obsoletos deste módulo para manter a grade limpa
    DB::table('conteudos')
        ->where('aula_id', $aulaId)
        ->whereNotIn('titulo', $keptTitles)
        ->delete();
}

$totalAulas = DB::table('aulas')->where('curso_id', $cursoId)->count();
$totalConteudos = DB::table('conteudos')
    ->whereIn('aula_id', DB::table('aulas')->where('curso_id', $cursoId)->pluck('id'))
    ->count();

echo json_encode([
    'curso_id' => $cursoId,
    'titulo' => $courseTitle,
    'aulas' => $totalAulas,
    'conteudos' => $totalConteudos,
    'xp_maximo' => $totalConteudos * 10,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
