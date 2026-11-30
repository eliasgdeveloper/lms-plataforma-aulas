<?php
/**
 * Seed completo e idempotente do curso CorelDRAW em Missão (32 Módulos, 162 Vídeo-aulas 100% PT-BR):
 * - Apenas aulas do Prof. Elias Gomes + vídeos públicos em PT-BR do canal @COISASDEDESIGNER (David Nell), com créditos.
 * - Zero vídeos em inglês e zero vídeos restritos a membros.
 * - 32 Resumos, 32 PDFs, 32 Decks de Cards, 32 Arenas Interativas, 32 Quizzes, 10 Provas e link do remove.bg no Módulo 19.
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

$MEMO = 'Memorização ativa: tente lembrar a função, atalho ou regra de design no CorelDRAW antes de virar o card.';

$courseTitle = 'CorelDRAW em Missão — Do Zero à Vetorização';
$existingCourse = DB::table('cursos')->where('titulo', $courseTitle)->first();
$coursePayload = [
    'titulo' => $courseTitle,
    'descricao' => 'Curso completo 100% em Português do Brasil de CorelDRAW Graphics Suite e Design Gráfico em 32 módulos e 162 vídeo-aulas (48h a 65h). Aulas do Prof. Elias Gomes + curadoria completa do canal Coisas de Designer (David Nell), 32 guias em PDF, cards de memorização, 32 Arenas interativas com XP/estrelas/carinhas, remoção de fundo (CorelDRAW + remove.bg), 32 quizzes e 10 provas.',
    'categoria' => 'Design Grafico',
    'duracao_horas_min' => 48,
    'duracao_horas_max' => 65,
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

$enrollEmails = ['usertesteai@codar.local', 'aluno@example.com', 'leandro@codar.local'];
$enrollIds = [3, 11, 13];
foreach ($enrollEmails as $em) {
    $uid = DB::table('users')->where('email', $em)->value('id');
    if ($uid) {
        $enrollIds[] = (int) $uid;
    }
}
foreach (array_unique($enrollIds) as $uid) {
    $existsMat = DB::table('matriculas')->where('curso_id', $cursoId)->where('aluno_id', $uid)->exists();
    if (!$existsMat) {
        DB::table('matriculas')->insert([
            'curso_id' => $cursoId,
            'aluno_id' => $uid,
            'turma_id' => null,
            'status' => 'ativa',
            'progresso_percentual' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}

$REF_COREL = 'https://www.coreldraw.com/br/';
$modulesData = [
    [
        'ordem' => 1,
        'titulo' => '01 · [Basico] Introdução ao CorelDRAW, .CDR e Primeiros Passos',
        'desc' => 'Apresentação do CorelDRAW, extensão .CDR, instalação, licenciamento e primeiros passos em PT-BR.',
        'resumo' => 'Missão 01 — Introdução ao CorelDRAW, .CDR e Primeiros Passos

Apresentação do CorelDRAW, extensão .CDR, instalação, licenciamento e primeiros passos em PT-BR.

Dica de Designer & CorelDRAW:
Salve seus arquivos editáveis sempre em .CDR antes de exportar para PDF, PNG ou JPG.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo Principal · Aula 01: Apresentação e Interface (Prof. Elias)', 'https://www.youtube.com/embed/cwAiXvqFuxw', 'Aula 01 do Prof. Elias Gomes apresentando a interface, primeiros passos e visão geral do CorelDRAW.'),
            vid('Vídeo PT-BR · Curso Grátis de Corel Draw Completo do zero ao avançado  2023 — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/8YI51oCgnA8', 'Curso Grátis de Corel Draw Completo do zero ao avançado  2023 (25 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Revelado! Onde comprar o Corel Draw mais barato! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/2UNKi1g5KqQ', 'Onde comprar o Corel DRAW 2022 mais barato? Onde comprar o Corel DRAW Original? (11 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · O Corel não instala no meu computador! Como resolver? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/tAQe79Zv-hs', 'O corel não instala no seu computador? Por que você não consegue instalar o Corel Draw? (7 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('.CDR', 'Formato vetorial nativo editável do CorelDRAW que preserva camadas, nós, textos e efeitos.', 'Atalho / Formato'),
            flip('Ctrl + N', 'Cria um novo documento no CorelDRAW com página, dimensões e modo de cor.', 'Atalho'),
            flip('F4', 'Enquadra todos os objetos da página na janela de visualização.', 'Atalho'),
            flip('Barra de Propriedades', 'Barra dinâmica que exibe opções específicas da ferramenta ou objeto selecionado.', 'Interface'),
            flip('CorelDRAW Graphics Suite', 'Conjunto completo que inclui CorelDRAW (vetor), PHOTO-PAINT (bitmap) e Font Manager.', 'Conceito'),
            flip('Ctrl + S', 'Salva o projeto atual em .CDR. Use versões incrementais para projetos grandes.', 'Atalho'),
            flip('Ctrl + O', 'Abre um arquivo .CDR ou compatível existente no computador.', 'Atalho'),
            flip('F2', 'Ativa a ferramenta Zoom com um clique; botão direito reduz o zoom.', 'Atalho'),
            flip('Barra de Status', 'Exibe coordenadas do cursor, dicas da ferramenta ativa e cor do objeto.', 'Interface'),
            flip('Boas-vindas (Welcome)', 'Tela inicial com documentos recentes, modelos e criação rápida.', 'Interface'),
        ],
        'quiz' => quizPack('Quiz 01 · Introdução ao CorelDRAW, .CDR e Primeiros Passos', [
            q_mcq('Qual é a extensão nativa dos projetos editáveis do CorelDRAW?', ['PSD', 'CDR', 'AI', 'DOCX'], 1),
            q_input('Qual tecla enquadra TODOS os objetos do documento na tela?', 'F4'),
            q_match('Associe cada recurso à sua função:', [['Barra de Propriedades', 'Opções do item ativo'], ['.CDR', 'Arquivo fonte editável'], ['F2', 'Ferramenta Zoom']]),
            q_mcq('Qual conceito corresponde a: "Enquadra todos os objetos da página na janela de visualização."?', ['.CDR', 'F4', 'Barra de Propriedades', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Barra dinâmica que exibe opções específicas da ferramenta ou objeto selecionado."?', ['Barra de Propriedades', 'Ctrl + N', 'F4', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 01 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 2,
        'titulo' => '02 · [Basico] Interface, Workspace, Tema Escuro e Barra de Ferramentas',
        'desc' => 'Domine a interface em PT-BR, janelas de encaixe (Dockers), tema escuro e restauração de barras.',
        'resumo' => 'Missão 02 — Interface, Workspace, Tema Escuro e Barra de Ferramentas

Domine a interface em PT-BR, janelas de encaixe (Dockers), tema escuro e restauração de barras.

Dica de Designer & CorelDRAW:
Se uma ferramenta sumir da barra, clique no \'+\' no final da Caixa de Ferramentas ou restaure o Workspace com F8 ao abrir.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · CorelDRAW Graphics Suite do Zero: Guia Completo para Iniciantes (Passo a Passo) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/7WxyeWDZhG0', 'CorelDRAW Graphics Suite do Zero: Guia Completo para Iniciantes (Passo a Passo) (34 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar o CorelDraw? - Conhecendo a interface — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/qjrX2YKNGJI', 'Conheça a interface do Corel Draw nessa aula do nosso Curso Grátis de Corel Draw. (16 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como deixar o Corel com tema escuro igual o illustrator de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/rQP2xfZCjP0', 'Como deixar o Corel com tema escuro igual o illustrator de modo fácil?Como mudar a aparência do Corel? (7 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Ferramenta sumiu da barra no Corel! Como arrumar? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/_iKd8i9Y_Mo', 'Aula em Português do Brasil (5 min) sobre Interface, Workspace, Tema Escuro e Barra de Ferramentas. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Janelas de Encaixe (Dockers)', 'Painéis laterais (Objetos, Propriedades, Alinhar, Efeitos) que ficam acoplados à direita.', 'Interface'),
            flip('Tema Escuro', 'Aparência configurável em Ferramentas > Opções > Personalização para reduzir fadiga visual.', 'Workspace'),
            flip('Botão \'+\' da Barra', 'Permite exibir ou ocultar ferramentas específicas na Caixa de Ferramentas.', 'Interface'),
            flip('F8 na Abertura', 'Segurar F8 ao iniciar o CorelDRAW restaura o Workspace padrão de fábrica.', 'Atalho'),
            flip('Paleta de Cores', 'Faixa lateral direita: clique esquerdo aplica preenchimento; clique direito aplica contorno.', 'Interface'),
            flip('Ctrl + J', 'Abre diretamente a janela de Opções do CorelDRAW e Workspace.', 'Atalho'),
            flip('Barra Padrão', 'Contém ícones rápidos de Novo, Abrir, Salvar, Imprimir, Desfazer e Zoom.', 'Interface'),
            flip('Paleta de Documentos', 'Faixa inferior que armazena todas as cores já utilizadas no arquivo atual.', 'Interface'),
            flip('Desfazer (Ctrl + Z)', 'Reverte a última ação; o CorelDRAW permite dezenas de níveis de histórico.', 'Atalho'),
            flip('Refazer (Ctrl + Shift + Z)', 'Reaplica uma ação que foi desfeita com Ctrl + Z.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 02 · Interface, Workspace, Tema Escuro e Barra de Ferramentas', [
            q_mcq('Onde ficam acoplados os painéis de Objetos, Propriedades e Efeitos no CorelDRAW?', ['Na Barra de Status', 'Nas Janelas de Encaixe (Dockers)', 'Na Paleta de Documentos', 'No Menu Ajuda'], 1),
            q_input('Qual tecla restaurar o Workspace padrão se segurada ao abrir o CorelDRAW?', 'F8'),
            q_match('Associe os cliques na Paleta de Cores:', [['Botão esquerdo', 'Aplica Preenchimento'], ['Botão direito', 'Aplica Contorno'], ['Segurar clique', 'Abre tons variantes']]),
            q_mcq('Qual conceito corresponde a: "Permite exibir ou ocultar ferramentas específicas na Caixa de Ferramentas."?', ['Janelas de Encaixe (Dockers)', 'Botão \'+\' da Barra', 'F8 na Abertura', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Segurar F8 ao iniciar o CorelDRAW restaura o Workspace padrão de fábrica."?', ['F8 na Abertura', 'Tema Escuro', 'Botão \'+\' da Barra', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 02 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 3,
        'titulo' => '03 · [Basico] Vetor vs. Bitmap, DPI, Resolução e Formatos de Arquivo',
        'desc' => 'Entenda a diferença matemática entre vetor e bitmap, 72 vs 300 DPI, PPI e formatos de exportação.',
        'resumo' => 'Missão 03 — Vetor vs. Bitmap, DPI, Resolução e Formatos de Arquivo

Entenda a diferença matemática entre vetor e bitmap, 72 vs 300 DPI, PPI e formatos de exportação.

Dica de Designer & CorelDRAW:
Vetores escalam infinitamente sem perder nitidez; bitmaps (fotos) dependem de DPI adequado (300 DPI para impressão).

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · O que é um vetor como funciona uma imagem vetorial no coreldraw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/s5XJoZlTbvM', 'Aprenda a diferença entre uma imagem e um vetor. (12 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Entenda qual a diferença entre vetor e bitmap de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/G3ngAf9vx2A', 'Aula em Português do Brasil (20 min) sobre Vetor vs. Bitmap, DPI, Resolução e Formatos de Arquivo. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · O que é DPI? O que é resolução? CorelDraw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/_ndCXzzDbNQ', 'Nessa aula do curso grátis de Corel Draw  você vai aprender: (15 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · AULÃO SOBRE RESOLUÇÃO DPI e QUALIDADE DE IMAGEM   72DPI x 300DPI e DPIxPPI — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/C2CA_M1cghE', 'AULÃO SOBRE RESOLUÇÃO DPI e QUALIDADE DE IMAGEM   72DPI x 300DPI e DPIxPPI. (31 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Corel deixa a foto em baixa qualidade? Entenda o DPI no corel! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/4m_iEgoS7A0', 'O corel deixa a imagem em baixa resolução? Por que a imagem convertida fica em qualidade baixa Corel Draw? (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Vetor', 'Gráfico formado por equações matemáticas (nós e curvas); nunca pixeliza ao ampliar.', 'Conceito'),
            flip('Bitmap (Raster)', 'Imagem formada por grade fixa de pixels (JPG, PNG); perde qualidade se ampliada demais.', 'Conceito'),
            flip('300 DPI', 'Resolução padrão recomendada para impressão gráfica nítida em cartões, flyers e revistas.', 'Pré-Impressão'),
            flip('72 DPI / PPI', 'Resolução típica para exibição em telas, web e redes sociais.', 'Digital'),
            flip('PNG vs JPG', 'PNG suporta fundo transparente sem perda; JPG comprime fotos sem transparência.', 'Formatos'),
            flip('72 / 96 PPI', 'Resolução típica para telas, redes sociais e interfaces digitais.', 'Digital'),
            flip('Escala Infinita', 'Propriedade matemática do vetor: amplia para outdoor sem pixelar.', 'Conceito'),
            flip('Pixelação', 'Distorção em blocos visível ao ampliar imagens bitmap além do tamanho original.', 'Bitmap'),
            flip('Exportar Web', 'PNG (fundo transparente) ou JPG (fotos) para entrega digital.', 'Formato'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 03 · Vetor vs. Bitmap, DPI, Resolução e Formatos de Arquivo', [
            q_mcq('Qual formato é vetorial e escala para um outdoor de 9 metros sem pixelizar?', ['JPG 72 DPI', 'Vetor (.CDR / .SVG / PDF vetorial)', 'PNG 500x500px', 'BMP'], 1),
            q_input('Qual a resolução padrão (em DPI) recomendada para impressão gráfica?', '300'),
            q_match('Associe cada conceito:', [['Vetor', 'Escala infinita sem pixelizar'], ['Bitmap', 'Grade fixa de pixels'], ['PNG', 'Suporta transparência']]),
            q_mcq('Qual conceito corresponde a: "Resolução padrão recomendada para impressão gráfica nítida em cartões, flyers e revistas."?', ['Vetor', '300 DPI', '72 DPI / PPI', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Resolução típica para exibição em telas, web e redes sociais."?', ['72 DPI / PPI', 'Bitmap (Raster)', '300 DPI', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 03 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 4,
        'titulo' => '04 · [Basico] Configuração de Página, Réguas, Linhas-Guia e Workspace',
        'desc' => 'Configure páginas (A4, cartão, outdoor), réguas, linhas-guia, distância de deslocamento (Nudge) e borda de página.',
        'resumo' => 'Missão 04 — Configuração de Página, Réguas, Linhas-Guia e Workspace

Configure páginas (A4, cartão, outdoor), réguas, linhas-guia, distância de deslocamento (Nudge) e borda de página.

Dica de Designer & CorelDRAW:
Configure as unidades (mm para gráfica, px para web) e a distância de deslocamento (Nudge) antes de começar o layout.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como configurar uma página no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/cpQGeSSCam8', 'MAis uma aula do nosso curso grátis de CorelDraw 2022. Como abrir um novo documento no Corel Draw? (22 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar régua e linhas guias no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ocJFhfprBn4', 'Como usar régua no Corel Draw? Como usar Linhas Guias no corel? Pra que servem as linhas guias no corel? (23 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como remover a página do corel remover  borda e a sombra da página — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/LXw1ldFq39g', 'Como fazercartão de visitas duplo no corel? Como fazer uma arte para cartão de visitas duplo no corel draw? (8 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como mudar a cor de fundo da página no Corel de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/bVMWdWdKmmU', 'Aula em Português do Brasil (7 min) sobre Configuração de Página, Réguas, Linhas-Guia e Workspace. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como mudar a distância de deslocamento das setas do teclado no Corel de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/TUFGa_2Yjhk', 'Aula em Português do Brasil (6 min) sobre Configuração de Página, Réguas, Linhas-Guia e Workspace. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Linhas-Guia', 'Guias não imprimíveis puxadas das réguas para alinhar margens, sangrias e colunas.', 'Precisão'),
            flip('Nudge (Deslocamento)', 'Distância que o objeto se move ao pressionar as setas do teclado (configurada na Barra de Propriedades sem seleção).', 'Produtividade'),
            flip('Milímetros vs Pixels', 'Use milímetros/centímetros para impressão gráfica e pixels para telas e redes sociais.', 'Unidades'),
            flip('Múltiplas Páginas', 'Permite criar frente/verso ou catálogos inteiros dentro de um mesmo arquivo .CDR.', 'Documento'),
            flip('Ocultar Borda da Página', 'Opção em Exibir > Página para trabalhar em área livre sem sombra ou borda.', 'Workspace'),
            flip('Réguas (Ctrl + Shift + R)', 'Exibem medidas em mm, cm ou px nas bordas da área de trabalho.', 'Interface'),
            flip('Alinhar às Guias (Alt + Z)', 'Ativa/desativa o encaixe magnético de objetos nas linhas-guia.', 'Atalho'),
            flip('Sangria (Bleed)', 'Margem extra de 3 mm a 5 mm além do corte para evitar filetes brancos.', 'Pré-Impressão'),
            flip('Orientação da Página', 'Alterna entre Retrato (vertical) e Paisagem (horizontal) na Barra de Propriedades.', 'Layout'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 04 · Configuração de Página, Réguas, Linhas-Guia e Workspace', [
            q_mcq('Qual unidade de medida é padrão para peças gráficas impressas (cartões, flyers, A4)?', ['Pixels', 'Milímetros ou Centímetros', 'Pontos de tela', 'Bytes'], 1),
            q_input('Como chamamos a distância configurável de movimento ao usar as setas do teclado?', 'Nudge'),
            q_match('Associe:', [['Réguas', 'Origem das linhas-guia'], ['mm / cm', 'Impressão gráfica'], ['px', 'Redes sociais e web']]),
            q_mcq('Qual conceito corresponde a: "Use milímetros/centímetros para impressão gráfica e pixels para telas e redes sociais."?', ['Linhas-Guia', 'Milímetros vs Pixels', 'Múltiplas Páginas', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Permite criar frente/verso ou catálogos inteiros dentro de um mesmo arquivo .CDR."?', ['Múltiplas Páginas', 'Nudge (Deslocamento)', 'Milímetros vs Pixels', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 04 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 01 · Avaliação dos Módulos 01 a 04', [
            q_mcq('Qual é a extensão nativa dos projetos editáveis do CorelDRAW?', ['PSD', 'CDR', 'AI', 'DOCX'], 1),
            q_input('Qual tecla enquadra TODOS os objetos do documento na tela?', 'F4'),
            q_match('Associe cada recurso à sua função:', [['Barra de Propriedades', 'Opções do item ativo'], ['.CDR', 'Arquivo fonte editável'], ['F2', 'Ferramenta Zoom']]),
            q_mcq('Onde ficam acoplados os painéis de Objetos, Propriedades e Efeitos no CorelDRAW?', ['Na Barra de Status', 'Nas Janelas de Encaixe (Dockers)', 'Na Paleta de Documentos', 'No Menu Ajuda'], 1),
            q_input('Qual tecla restaurar o Workspace padrão se segurada ao abrir o CorelDRAW?', 'F8'),
            q_match('Associe os cliques na Paleta de Cores:', [['Botão esquerdo', 'Aplica Preenchimento'], ['Botão direito', 'Aplica Contorno'], ['Segurar clique', 'Abre tons variantes']]),
            q_mcq('Qual formato é vetorial e escala para um outdoor de 9 metros sem pixelizar?', ['JPG 72 DPI', 'Vetor (.CDR / .SVG / PDF vetorial)', 'PNG 500x500px', 'BMP'], 1),
            q_input('Qual a resolução padrão (em DPI) recomendada para impressão gráfica?', '300'),
            q_match('Associe cada conceito:', [['Vetor', 'Escala infinita sem pixelizar'], ['Bitmap', 'Grade fixa de pixels'], ['PNG', 'Suporta transparência']]),
            q_mcq('Qual unidade de medida é padrão para peças gráficas impressas (cartões, flyers, A4)?', ['Pixels', 'Milímetros ou Centímetros', 'Pontos de tela', 'Bytes'], 1),
            q_input('Como chamamos a distância configurável de movimento ao usar as setas do teclado?', 'Nudge'),
            q_match('Associe:', [['Réguas', 'Origem das linhas-guia'], ['mm / cm', 'Impressão gráfica'], ['px', 'Redes sociais e web']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 5,
        'titulo' => '05 · [Basico] Caixa de Ferramentas, Atalhos, Seleção e Transformações',
        'desc' => 'Domine atalhos essenciais, ferramenta Seleção, inclinar, espelhar, rotacionar e painel Transformar.',
        'resumo' => 'Missão 05 — Caixa de Ferramentas, Atalhos, Seleção e Transformações

Domine atalhos essenciais, ferramenta Seleção, inclinar, espelhar, rotacionar e painel Transformar.

Dica de Designer & CorelDRAW:
Clique uma vez para redimensionar; clique uma segunda vez no mesmo objeto para ativar as alças de rotação, pivô e inclinação.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo Principal · Aula 03: Caixa de Ferramentas, Importação e Bézier (Prof. Elias)', 'https://www.youtube.com/embed/3-4c5fbFfRs', 'Aula 03 do Prof. Elias Gomes sobre importação de referência (Ctrl+I), bloqueio de objeto e traçado com Bézier.'),
            vid('Vídeo PT-BR · Principais Atalhos para o Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/MNSpJsWaAoY', 'Quais são os principais atalhos no Corel Draw? Pra que servem os atalhos no corel? (27 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como mover, deformar ou inclinar objetos no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/nelYhYHiADU', 'Como deformar objetos no corel draw? (20 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar a ferramenta de transformar para criar cópias perfeitas no Corel — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/By9n6mjdV3w', 'Como usar a ferramenta de transformar para criar cópias perfeitas no Corel? Como fazer várias cópias no Corel. (16 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como girar elementos no corel de modo fácil e rápido — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/RoxiZkG1jW8', 'Como girar elementos no corel de modo fácil e rápido (6 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Ctrl + D', 'Duplica o objeto selecionado com deslocamento inteligente (ou repete a última transformação).', 'Atalho'),
            flip('Barra de Espaço', 'Alterna rapidamente entre a ferramenta atual e a ferramenta Seleção.', 'Atalho'),
            flip('Pivô de Rotação', 'Centro (círculo) que pode ser arrastado para girar o objeto ao redor de outro ponto.', 'Transformação'),
            flip('Painel Transformar (Alt+F7)', 'Aplica posição, rotação, escala e cópias exatas com precisão numérica.', 'Precisão'),
            flip('Espelhar Horizontal/Vertical', 'Inverte o objeto na Barra de Propriedades mantendo simetria.', 'Transformação'),
            flip('Espaço (Seleção)', 'Alterna rapidamente entre a ferramenta atual e a ferramenta Seleção.', 'Atalho'),
            flip('Shift + Clique', 'Seleciona múltiplos objetos ou redimensiona proporcionalmente a partir do centro.', 'Atalho'),
            flip('Duplo Clique na Seleção', 'Alterna as alças do objeto de redimensionamento para rotação e inclinação.', 'Ferramenta'),
            flip('Tecla \'+\' (NumPad)', 'Cria uma cópia exata do objeto selecionado exatamente na mesma posição.', 'Atalho'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 05 · Caixa de Ferramentas, Atalhos, Seleção e Transformações', [
            q_mcq('Qual atalho duplica objetos e repete transformações consecutivas no CorelDRAW?', ['Ctrl + Z', 'Ctrl + D', 'Ctrl + B', 'Alt + F4'], 1),
            q_input('Qual tecla alterna rapidamente entre a ferramenta ativa e a ferramenta Seleção?', 'Espaco'),
            q_match('Associe os atalhos:', [['Ctrl + D', 'Duplicar objeto'], ['Ctrl + Z', 'Desfazer ação'], ['Alt + F7', 'Docker Transformar']]),
            q_mcq('Qual conceito corresponde a: "Centro (círculo) que pode ser arrastado para girar o objeto ao redor de outro ponto."?', ['Ctrl + D', 'Pivô de Rotação', 'Painel Transformar (Alt+F7)', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Aplica posição, rotação, escala e cópias exatas com precisão numérica."?', ['Painel Transformar (Alt+F7)', 'Barra de Espaço', 'Pivô de Rotação', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 05 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 6,
        'titulo' => '06 · [Basico] Formas Geométricas, Cantos Arredondados e Pixel Art',
        'desc' => 'Construa ilustrações com Retângulos (F6), Elipses (F7), arredondamento de cantos e desenho em grade.',
        'resumo' => 'Missão 06 — Formas Geométricas, Cantos Arredondados e Pixel Art

Construa ilustrações com Retângulos (F6), Elipses (F7), arredondamento de cantos e desenho em grade.

Dica de Designer & CorelDRAW:
Segure Ctrl ao desenhar com Retângulo ou Elipse para criar quadrados e círculos perfeitos.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Fácil - Como fazer um desenho no Corel Draw usando apenas retângulos — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/j3q-HJkdFQ0', 'Como fazer um desenho pixelizado? (11 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como arredondar cantos no CorelDraw? - Fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/n6smi71OvvA', 'Como arredondar cantos no CorelDraw? (7 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como arredondar cantos de qualquer objeto no CorelDraw? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/4LloRkXtDlg', 'Como arredondar cantos no CorelDraw? (9 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um desenho pixelizado no Corel Draw - Super Mário 8bits — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/0Rdv9NLo6FA', 'Como fazer um desenho pixelizado? (9 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('F6', 'Ativa a ferramenta Retângulo (segure Ctrl para quadrado perfeito).', 'Atalho'),
            flip('F7', 'Ativa a ferramenta Elipse (segure Ctrl para círculo perfeito).', 'Atalho'),
            flip('Cadeado de Cantos', 'Na Barra de Propriedades, permite arredondar os 4 cantos juntos ou individualmente.', 'Formas'),
            flip('Filete / Chanfro / Vieira', 'Docker para arredondar ou chanfrar cantos de qualquer objeto já convertido em curvas.', 'Edição'),
            flip('Y (Polígono)', 'Ativa a ferramenta Polígono para criar triângulos, hexágonos e estrelas.', 'Atalho'),
            flip('F6 (Retângulo)', 'Ativa a ferramenta Retângulo; segure Ctrl para desenhar quadrado perfeito.', 'Ferramenta'),
            flip('F7 (Elipse)', 'Ativa a ferramenta Elipse; segure Ctrl para desenhar círculo perfeito.', 'Ferramenta'),
            flip('Pixel Art com Grade', 'Usa a Grade de Documentos + preenchimento inteligente para arte em blocos.', 'Técnica'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 06 · Formas Geométricas, Cantos Arredondados e Pixel Art', [
            q_mcq('Qual tecla ativa a ferramenta Elipse no CorelDRAW?', ['F5', 'F6', 'F7', 'F8'], 2),
            q_input('Qual tecla devemos segurar ao desenhar um retângulo para obter um quadrado perfeito?', 'Ctrl'),
            q_match('Associe:', [['F6', 'Retângulo'], ['F7', 'Elipse'], ['Filete/Chanfro', 'Arredondar cantos em curvas']]),
            q_mcq('Qual conceito corresponde a: "Na Barra de Propriedades, permite arredondar os 4 cantos juntos ou individualmente."?', ['F6', 'Cadeado de Cantos', 'Filete / Chanfro / Vieira', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Docker para arredondar ou chanfrar cantos de qualquer objeto já convertido em curvas."?', ['Filete / Chanfro / Vieira', 'F7', 'Cadeado de Cantos', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 06 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 7,
        'titulo' => '07 · [Basico] Alinhamento, Distribuição e Painel de Objetos (Camadas)',
        'desc' => 'Alinhe e distribua com atalhos (L, R, T, B, C, E, P), encontre objetos invisíveis e domine o Docker Objetos.',
        'resumo' => 'Missão 07 — Alinhamento, Distribuição e Painel de Objetos (Camadas)

Alinhe e distribua com atalhos (L, R, T, B, C, E, P), encontre objetos invisíveis e domine o Docker Objetos.

Dica de Designer & CorelDRAW:
Use Ctrl+PageUp/PageDown ou Shift+PageUp/PageDown para reordenar objetos na pilha rapidamente.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar as ferramentas de alinhamento e distribuição no Corel de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/b_m9I4I2lL4', 'Como usar as ferramentas de alinhamento e distribuição no Corel de modo fácil? Como alinhar e distribuir objetos no Corel. (9 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Pra que serve o painel de objetos do Corel Draw como usar de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/3JRtdFbanRo', 'Aula em Português do Brasil (12 min) sobre Alinhamento, Distribuição e Painel de Objetos (Camadas). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como encontrar objetos invisíveis no Corel — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/nRhf6ZOyx5A', 'Como encontrar objetos invisíveis no corel? Como itens ocultos  no Corel Draw? Bem-vindo ao nosso curso gratuito de Corel Draw! (7 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como separar partes de um objeto único no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/jNUUhIAONSM', 'Aula em Português do Brasil (5 min) sobre Alinhamento, Distribuição e Painel de Objetos (Camadas). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Tecla P', 'Centraliza o(s) objeto(s) selecionado(s) exatamente no centro da página.', 'Atalho'),
            flip('C e E', 'C centraliza verticalmente (eixo horizontal); E centraliza horizontalmente entre objetos.', 'Atalho'),
            flip('L, R, T, B', 'Alinham respectivamente à Esquerda (Left), Direita (Right), Topo (Top) e Base (Bottom).', 'Atalho'),
            flip('Ctrl + G / Ctrl + U', 'Agrupa (Ctrl+G) ou desagrupa (Ctrl+U) múltiplos objetos selecionados.', 'Atalho'),
            flip('Ctrl + K (Separar)', 'Quebra à parte objetos combinados ou texto artístico em linhas/letras.', 'Atalho'),
            flip('Tecla C / E', 'C centraliza horizontalmente; E centraliza verticalmente os objetos selecionados.', 'Atalho'),
            flip('Shift + PageUp / PageDown', 'Envia o objeto selecionado para a frente de tudo ou para trás de tudo.', 'Atalho'),
            flip('Painel Objetos (Dockers)', 'Permite renomear, ocultar (olho), bloquear e reordenar camadas.', 'Interface'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 07 · Alinhamento, Distribuição e Painel de Objetos (Camadas)', [
            q_mcq('Qual tecla centraliza um objeto selecionado no meio exato da página?', ['A', 'C', 'P', 'M'], 2),
            q_input('Qual atalho agrupa objetos selecionados no CorelDRAW?', 'Ctrl+G'),
            q_match('Associe os atalhos de alinhamento:', [['L', 'Esquerda (Left)'], ['R', 'Direita (Right)'], ['T', 'Topo (Top)'], ['B', 'Base (Bottom)']]),
            q_mcq('Qual conceito corresponde a: "Alinham respectivamente à Esquerda (Left), Direita (Right), Topo (Top) e Base (Bottom)."?', ['Tecla P', 'L, R, T, B', 'Ctrl + G / Ctrl + U', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Agrupa (Ctrl+G) ou desagrupa (Ctrl+U) múltiplos objetos selecionados."?', ['Ctrl + G / Ctrl + U', 'C e E', 'L, R, T, B', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 07 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 8,
        'titulo' => '08 · [Basico] Importação (AI/EPS/PDF) e Exportação Básica (CDR, JPG, PNG, PDF)',
        'desc' => 'Importe arquivos externos (Ctrl+I), salve versões compatíveis em .CDR e exporte (Ctrl+E) para JPG, PNG e PDF.',
        'resumo' => 'Missão 08 — Importação (AI/EPS/PDF) e Exportação Básica (CDR, JPG, PNG, PDF)

Importe arquivos externos (Ctrl+I), salve versões compatíveis em .CDR e exporte (Ctrl+E) para JPG, PNG e PDF.

Dica de Designer & CorelDRAW:
Ao enviar arquivos .CDR para quem usa Corel mais antigo, escolha a versão de salvamento compatível na caixa Salvar Como.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como importar arquivos de Illustrator e EPS para o Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/COkOfTh846c', 'Aula em Português do Brasil (11 min) sobre Importação (AI/EPS/PDF) e Exportação Básica (CDR, JPG, PNG, PDF). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como salvar um arquivo no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/v6g2rhP1GFw', 'Aprenda a Salvar arquivos no Corel Draw. (8 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como salvar arquivos no CorelDraw JPG, PNG e PDF — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/d8hFCK3otpY', 'Como exportar arquivo em JPG no corel draw? (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Formatos de Arquivo no Design Gráfico: Qual Usar e Quando? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/PTkxHnkdUWo', 'Formatos de Arquivo no Design Gráfico: Qual Usar e Quando? (19 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Ctrl + I', 'Importa imagens, fotos, vetores AI, EPS, SVG ou PDF para dentro do documento atual.', 'Atalho'),
            flip('Ctrl + E', 'Exporta a arte ou apenas os objetos selecionados para JPG, PNG, SVG, EPS, etc.', 'Atalho'),
            flip('Somente Selecionados', 'Caixa essencial na janela Exportar para não exportar elementos fora da área desejada.', 'Exportação'),
            flip('Compatibilidade de Versão', 'Ao salvar .CDR, é possível escolher versões anteriores (ex.: X7, 2020) para abrir em outro PC.', 'Salvamento'),
            flip('EPS / AI / PDF', 'Formatos de intercâmbio vetorial entre CorelDRAW, Illustrator e gráficas.', 'Formatos'),
            flip('Ctrl + I (Importar)', 'Insere imagens, PDFs, EPS ou arquivos AI dentro do documento atual.', 'Atalho'),
            flip('Ctrl + E (Exportar)', 'Exporta a arte selecionada ou a página inteira para PNG, JPG, SVG ou PDF.', 'Atalho'),
            flip('Publicar em PDF', 'Gera PDF vetorial com controle de fontes em curvas, sangria e perfil CMYK.', 'Exportação'),
            flip('Ctrl + Q (Converter em Curvas)', 'Transforma textos e formas em nós editáveis para evitar falta de fontes.', 'Atalho'),
            flip('Compatibilidade AI/EPS', 'Ao importar vetores externos, verifique agrupamentos e máscaras de corte.', 'Fluxo'),
        ],
        'quiz' => quizPack('Quiz 08 · Importação (AI/EPS/PDF) e Exportação Básica (CDR, JPG, PNG, PDF)', [
            q_mcq('Qual atalho abre a janela de Importação de arquivos no CorelDRAW?', ['Ctrl + O', 'Ctrl + I', 'Ctrl + E', 'Ctrl + S'], 1),
            q_input('Qual atalho exporta o projeto para JPG, PNG ou SVG?', 'Ctrl+E'),
            q_match('Associe:', [['Ctrl + I', 'Importar arquivo para o projeto'], ['Ctrl + E', 'Exportar arte final'], ['Ctrl + S', 'Salvar arquivo .CDR']]),
            q_mcq('Qual conceito corresponde a: "Caixa essencial na janela Exportar para não exportar elementos fora da área desejada."?', ['Ctrl + I', 'Somente Selecionados', 'Compatibilidade de Versão', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Ao salvar .CDR, é possível escolher versões anteriores (ex.: X7, 2020) para abrir em outro PC."?', ['Compatibilidade de Versão', 'Ctrl + E', 'Somente Selecionados', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 08 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 02 · Avaliação dos Módulos 05 a 08', [
            q_mcq('Qual atalho duplica objetos e repete transformações consecutivas no CorelDRAW?', ['Ctrl + Z', 'Ctrl + D', 'Ctrl + B', 'Alt + F4'], 1),
            q_input('Qual tecla alterna rapidamente entre a ferramenta ativa e a ferramenta Seleção?', 'Espaco'),
            q_match('Associe os atalhos:', [['Ctrl + D', 'Duplicar objeto'], ['Ctrl + Z', 'Desfazer ação'], ['Alt + F7', 'Docker Transformar']]),
            q_mcq('Qual tecla ativa a ferramenta Elipse no CorelDRAW?', ['F5', 'F6', 'F7', 'F8'], 2),
            q_input('Qual tecla devemos segurar ao desenhar um retângulo para obter um quadrado perfeito?', 'Ctrl'),
            q_match('Associe:', [['F6', 'Retângulo'], ['F7', 'Elipse'], ['Filete/Chanfro', 'Arredondar cantos em curvas']]),
            q_mcq('Qual tecla centraliza um objeto selecionado no meio exato da página?', ['A', 'C', 'P', 'M'], 2),
            q_input('Qual atalho agrupa objetos selecionados no CorelDRAW?', 'Ctrl+G'),
            q_match('Associe os atalhos de alinhamento:', [['L', 'Esquerda (Left)'], ['R', 'Direita (Right)'], ['T', 'Topo (Top)'], ['B', 'Base (Bottom)']]),
            q_mcq('Qual atalho abre a janela de Importação de arquivos no CorelDRAW?', ['Ctrl + O', 'Ctrl + I', 'Ctrl + E', 'Ctrl + S'], 1),
            q_input('Qual atalho exporta o projeto para JPG, PNG ou SVG?', 'Ctrl+E'),
            q_match('Associe:', [['Ctrl + I', 'Importar arquivo para o projeto'], ['Ctrl + E', 'Exportar arte final'], ['Ctrl + S', 'Salvar arquivo .CDR']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 9,
        'titulo' => '09 · [Intermediario] Curvas, Bézier, Caneta e Mídia Artística',
        'desc' => 'Trace vetores limpos com Bézier, Caneta e Mão Livre, e crie traços expressivos com Mídia Artística.',
        'resumo' => 'Missão 09 — Curvas, Bézier, Caneta e Mídia Artística

Trace vetores limpos com Bézier, Caneta e Mão Livre, e crie traços expressivos com Mídia Artística.

Dica de Designer & CorelDRAW:
Menos nós = curva mais suave e profissional! Evite excesso de pontos ao contornar desenhos com Bézier.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como fazer desenhos no Corel Draw com a ferramenta de curvas — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/TNvLD_0i71M', 'Como desenhar no corel draw? Como desenhar usando ferramentas de curvas? (28 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como desenhar usando a mídia artística no corel draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/lz4k71oqlg0', 'Como desenhar no corel draw? Como usar a mídia artística no coreldraw? (27 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um desenho e colorir no Corel Draw de modo fácil usando a mídia artística — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/8Mk2K9FC35c', 'Como fazer um desenho e colorir no Corel Draw de modo fácil usando a mídia artística? Como desenhar no Corel. (27 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Ferramenta Bézier', 'Permite clicar para criar segmentos retos e clicar+arrastar para gerar alças de curvas.', 'Desenho'),
            flip('Ferramenta Caneta', 'Semelhante à Bézier, porém exibe pré-visualização em tempo real do próximo segmento.', 'Desenho'),
            flip('Mídia Artística (I)', 'Aplica pincéis, aspersores e traços caligráficos vetoriais sobre curvas.', 'Ilustração'),
            flip('Fechar Curva', 'Clicar exatamente no nó inicial fecha o caminho permitindo aplicar preenchimento.', 'Técnica'),
            flip('Menos Nós = Mais Fluidez', 'Princípio fundamental da vetorização limpa: posicione nós apenas nos extremos das curvas.', 'Regra de Ouro'),
            flip('F10 (Ferramenta Forma)', 'Seleciona e move nós, ajusta alças de curvatura e converte linha em curva.', 'Ferramenta'),
            flip('Nó Cúspide', 'Permite mover uma alça de curva independentemente da outra (quinas vivas).', 'Curvas'),
            flip('Nó Suave / Simétrico', 'Mantém transição contínua e tangente entre dois segmentos curvos.', 'Curvas'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 09 · Curvas, Bézier, Caneta e Mídia Artística', [
            q_mcq('Qual prática garante curvas vetoriais mais suaves e profissionais na Bézier?', ['Colocar o máximo de nós possível', 'Usar o menor número de nós nos extremos das curvas', 'Usar apenas linhas retas', 'Rasterizar o desenho'], 1),
            q_input('Qual tecla ativa a ferramenta Mídia Artística no CorelDRAW?', 'I'),
            q_match('Associe:', [['Bézier', 'Traçado por nós e alças'], ['Caneta', 'Pré-visualiza o próximo trecho'], ['Mídia Artística', 'Pincéis e traços expressivos']]),
            q_mcq('Qual conceito corresponde a: "Aplica pincéis, aspersores e traços caligráficos vetoriais sobre curvas."?', ['Ferramenta Bézier', 'Mídia Artística (I)', 'Fechar Curva', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Clicar exatamente no nó inicial fecha o caminho permitindo aplicar preenchimento."?', ['Fechar Curva', 'Ferramenta Caneta', 'Mídia Artística (I)', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 09 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 10,
        'titulo' => '10 · [Intermediario] Mesa Digitalizadora e Pressão de Traço no CorelDRAW',
        'desc' => 'Configure mesa digitalizadora (Wacom) e sensibilidade à pressão para ilustrações e pixel art vetorial.',
        'resumo' => 'Missão 10 — Mesa Digitalizadora e Pressão de Traço no CorelDRAW

Configure mesa digitalizadora (Wacom) e sensibilidade à pressão para ilustrações e pixel art vetorial.

Dica de Designer & CorelDRAW:
Ative o suporte à pressão na Mídia Artística ou ferramenta Mão Livre para variar a espessura do traço naturalmente.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar uma mesa digitalizadora no Corel de modo fácil - Wacom One — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/_pjH1CNUt-g', 'Como usar uma mesa digitalizadora no Corel de modo fácil - Wacom One? Como configurar mesa digitalizadora. (23 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como configurar pressão de mesa digitalizadora no Corel de modo fácil - wacon one — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/AcZmSHIJgzw', 'Como configurar pressão de mesa digitalizadora no Corel de modo fácil - wacon one? Como configurar mesa digitalizadora. (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer desenho pixelizados no Corel ganhar dinheiro com pixel art — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Ta_sFXYWpaE', 'Aula em Português do Brasil (11 min) sobre Mesa Digitalizadora e Pressão de Traço no CorelDRAW. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Sensibilidade à Pressão', 'Permite variar a largura do traço conforme a força aplicada com a caneta da mesa.', 'Hardware'),
            flip('Mão Livre + Suavização', 'Ajustar a suavização de mão livre evita tremores ao desenhar com mouse ou caneta.', 'Técnica'),
            flip('Mapeamento de Tela', 'Configuração do driver da mesa para corresponder exatamente à área do monitor.', 'Configuração'),
            flip('Traço Caligráfico', 'Tipo de pincel na Mídia Artística ideal para arte-final com caneta.', 'Ilustração'),
            flip('Botões da Caneta', 'Podem ser mapeados para Ctrl+Z ou Pan (arrastar tela) acelerando o fluxo.', 'Produtividade'),
            flip('Pressão da Caneta', 'Controla a espessura variável do traço conforme a força aplicada na mesa.', 'Hardware'),
            flip('Suavização de Traço', 'Reduz tremores manuais ao desenhar à mão livre com Mídia Artística.', 'Propriedade'),
            flip('Caligrafia Digital', 'Combina ângulo de pena e pressão para letterings e ilustrações orgânicas.', 'Técnica'),
            flip('Driver Wacom / Mesa', 'Deve estar atualizado e com Windows Ink configurado para evitar atrasos.', 'Setup'),
            flip('Atalhos na Caneta', 'Configure os botões da caneta para Desfazer (Ctrl+Z) e Pan (H).', 'Produtividade'),
        ],
        'quiz' => quizPack('Quiz 10 · Mesa Digitalizadora e Pressão de Traço no CorelDRAW', [
            q_mcq('Qual recurso da mesa digitalizadora permite variar a espessura do traço pela força da mão?', ['DPI', 'Sensibilidade à Pressão', 'Sangria', 'PowerClip'], 1),
            q_input('Qual atalho é recomendado mapear em um botão da caneta para corrigir erros rápido?', 'Ctrl+Z'),
            q_match('Associe:', [['Suavização', 'Reduz tremores no traço'], ['Pressão', 'Varia espessura do pincel'], ['Pixel Art', 'Ilustração em grade']]),
            q_mcq('Qual conceito corresponde a: "Configuração do driver da mesa para corresponder exatamente à área do monitor."?', ['Sensibilidade à Pressão', 'Mapeamento de Tela', 'Traço Caligráfico', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Tipo de pincel na Mídia Artística ideal para arte-final com caneta."?', ['Traço Caligráfico', 'Mão Livre + Suavização', 'Mapeamento de Tela', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 10 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 11,
        'titulo' => '11 · [Intermediario] Modelagem Booleana: Soldar, Aparar, Intersecção e Símbolos',
        'desc' => 'Domine Soldar, Aparar, Intersecção, Simplificar, Frente menos Verso, Combinar e criação de símbolos.',
        'resumo' => 'Missão 11 — Modelagem Booleana: Soldar, Aparar, Intersecção e Símbolos

Domine Soldar, Aparar, Intersecção, Simplificar, Frente menos Verso, Combinar e criação de símbolos.

Dica de Designer & CorelDRAW:
A ordem de seleção importa em Aparar e Frente menos Verso: selecione primeiro o objeto cortador, depois o alvo!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo Principal · Aula 05: Aparar (Trim), Intersecção e Cores (Prof. Elias)', 'https://www.youtube.com/embed/NiJrvVn3DsE', 'Aula 05 do Prof. Elias Gomes com modelagem booleana (Aparar/Soldar/Intersecção) aplicada na prática.'),
            vid('Vídeo PT-BR · Como Aparar ou Soldar elementos no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/XVWhhLhKn4M', 'Como aparar ou soldar objetos no Corel Draw? Pra que serve a ferramenta de soldar e aparar no corel? (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como desenhar símbolos usando formas simples no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/6u2g9kYPTVg', 'Como desenhar simbolos usando formas simples no Corel Draw de modo fácil? Como desenhar o escudo do capitão américa noCorel? (12 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Soldar (Weld)', 'Une dois ou mais objetos em uma única forma contínua com contorno único.', 'Booleana'),
            flip('Aparar (Trim)', 'Recorta a área de um objeto usando a silhueta de outro objeto sobreposto.', 'Booleana'),
            flip('Intersecção', 'Gera um novo objeto apenas com a região onde os objetos originais se sobrepõem.', 'Booleana'),
            flip('Simplificar', 'Apara automaticamente áreas ocultas atrás de objetos frontais sem destruir a camada da frente.', 'Booleana'),
            flip('Ctrl + L (Combinar)', 'Combina objetos criando vazados onde há sobreposição (essencial para letras como \'O\' e \'A\').', 'Atalho'),
            flip('Símbolos (Ctrl + F3)', 'Instâncias vinculadas: editar o símbolo mestre atualiza todas as cópias.', 'Recurso'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
            flip('F4 (Enquadrar)', 'Ajusta o zoom para mostrar todos os objetos da página na tela.', 'Atalho'),
            flip('Barra de Propriedades', 'Atualiza dinamicamente com os controles exatos da ferramenta ou seleção atual.', 'Interface'),
        ],
        'quiz' => quizPack('Quiz 11 · Modelagem Booleana: Soldar, Aparar, Intersecção e Símbolos', [
            q_mcq('Qual operação booleana une dois objetos em uma única silhueta contínua?', ['Aparar', 'Soldar', 'Intersecção', 'Quebrar'], 1),
            q_input('Qual atalho combina dois objetos criando vazado na área sobreposta?', 'Ctrl+L'),
            q_match('Associe cada operação booleana:', [['Soldar', 'Une formas em uma só'], ['Aparar', 'Corta um objeto com outro'], ['Intersecção', 'Mantém apenas a área comum']]),
            q_mcq('Qual conceito corresponde a: "Gera um novo objeto apenas com a região onde os objetos originais se sobrepõem."?', ['Soldar (Weld)', 'Intersecção', 'Simplificar', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Apara automaticamente áreas ocultas atrás de objetos frontais sem destruir a camada da frente."?', ['Simplificar', 'Aparar (Trim)', 'Intersecção', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 11 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 12,
        'titulo' => '12 · [Intermediario] Sistemas de Cores: CMYK, RGB, Pantone e Códigos HEX',
        'desc' => 'Entenda quando usar CMYK, RGB, Tons de Cinza, Pantone e códigos hexadecimais sem distorcer cores na gráfica.',
        'resumo' => 'Missão 12 — Sistemas de Cores: CMYK, RGB, Pantone e Códigos HEX

Entenda quando usar CMYK, RGB, Tons de Cinza, Pantone e códigos hexadecimais sem distorcer cores na gráfica.

Dica de Designer & CorelDRAW:
Nunca feche arquivo de gráfica em RGB: o verde limão e azul neon do RGB ficam opacos ao converter para CMYK.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · O que é CMYK e o que é RGB? Qual a diferença? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ICu0G5aqCO8', 'Nessa aula do curso grátis de Corel Draw 2022 você vai aprender: (19 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como converter cores CMYK, RGB, TONS DE CINZA no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/NL2qaUNNLH8', 'Aula em Português do Brasil (14 min) sobre Sistemas de Cores: CMYK, RGB, Pantone e Códigos HEX. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Aprenda tudo o que você precisa saber sobre que é PANTONE e como usar no Design Gráfico — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ogWi4NwmhGA', 'Aprenda tudo o que você precisa saber sobre que é PANTONE e como usar no Design Gráfico. (28 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar cores com código no Corel de modo fácil? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/2gZm5kiV-vE', 'Aula em Português do Brasil (13 min) sobre Sistemas de Cores: CMYK, RGB, Pantone e Códigos HEX. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('RGB (Aditivo)', 'Red, Green, Blue — cores de luz usadas em telas, monitores, TVs e redes sociais.', 'Sistema de Cor'),
            flip('CMYK (Subtrativo)', 'Ciano, Magenta, Amarelo e Preto (Key) — tintas usadas na impressão gráfica.', 'Sistema de Cor'),
            flip('Pantone', 'Sistema de cores especiais (tintas prontas padronizadas) para fidelidade absoluta de marca.', 'Padrão'),
            flip('Código HEX (#RRGGBB)', 'Notação hexadecimal usada em web design, CSS e identidades digitais.', 'Digital'),
            flip('Preto Calçado vs 100% K', 'Textos pequenos pretos devem ser 100% K (C:0 M:0 Y:0 K:100) para não borrar na impressão.', 'Pré-Impressão'),
            flip('CMYK', 'Ciano, Magenta, Amarelo e Preto: modelo subtrativo obrigatório para gráfica.', 'Cor'),
            flip('RGB', 'Vermelho, Verde e Azul: modelo aditivo para monitores, web e redes sociais.', 'Cor'),
            flip('Pantone (Spot Color)', 'Sistema de cores especiais pré-misturadas para fidelidade exata de marca.', 'Cor'),
            flip('Gerenciamento de Cores', 'Evita diferenças drásticas entre o monitor e o material impresso.', 'Pré-Impressão'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 12 · Sistemas de Cores: CMYK, RGB, Pantone e Códigos HEX', [
            q_mcq('Qual sistema de cores deve ser usado para artes destinadas à impressão em gráfica?', ['RGB', 'CMYK', 'HEX', 'HSV'], 1),
            q_input('Qual a sigla do modelo de cores baseado em luz (Vermelho, Verde e Azul) para telas?', 'RGB'),
            q_match('Associe:', [['RGB', 'Telas e Redes Sociais'], ['CMYK', 'Impressão Gráfica'], ['Pantone', 'Tinta especial padronizada']]),
            q_mcq('Qual conceito corresponde a: "Sistema de cores especiais (tintas prontas padronizadas) para fidelidade absoluta de marca."?', ['RGB (Aditivo)', 'Pantone', 'Código HEX (#RRGGBB)', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Notação hexadecimal usada em web design, CSS e identidades digitais."?', ['Código HEX (#RRGGBB)', 'CMYK (Subtrativo)', 'Pantone', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 12 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 03 · Avaliação dos Módulos 09 a 12', [
            q_mcq('Qual prática garante curvas vetoriais mais suaves e profissionais na Bézier?', ['Colocar o máximo de nós possível', 'Usar o menor número de nós nos extremos das curvas', 'Usar apenas linhas retas', 'Rasterizar o desenho'], 1),
            q_input('Qual tecla ativa a ferramenta Mídia Artística no CorelDRAW?', 'I'),
            q_match('Associe:', [['Bézier', 'Traçado por nós e alças'], ['Caneta', 'Pré-visualiza o próximo trecho'], ['Mídia Artística', 'Pincéis e traços expressivos']]),
            q_mcq('Qual recurso da mesa digitalizadora permite variar a espessura do traço pela força da mão?', ['DPI', 'Sensibilidade à Pressão', 'Sangria', 'PowerClip'], 1),
            q_input('Qual atalho é recomendado mapear em um botão da caneta para corrigir erros rápido?', 'Ctrl+Z'),
            q_match('Associe:', [['Suavização', 'Reduz tremores no traço'], ['Pressão', 'Varia espessura do pincel'], ['Pixel Art', 'Ilustração em grade']]),
            q_mcq('Qual operação booleana une dois objetos em uma única silhueta contínua?', ['Aparar', 'Soldar', 'Intersecção', 'Quebrar'], 1),
            q_input('Qual atalho combina dois objetos criando vazado na área sobreposta?', 'Ctrl+L'),
            q_match('Associe cada operação booleana:', [['Soldar', 'Une formas em uma só'], ['Aparar', 'Corta um objeto com outro'], ['Intersecção', 'Mantém apenas a área comum']]),
            q_mcq('Qual sistema de cores deve ser usado para artes destinadas à impressão em gráfica?', ['RGB', 'CMYK', 'HEX', 'HSV'], 1),
            q_input('Qual a sigla do modelo de cores baseado em luz (Vermelho, Verde e Azul) para telas?', 'RGB'),
            q_match('Associe:', [['RGB', 'Telas e Redes Sociais'], ['CMYK', 'Impressão Gráfica'], ['Pantone', 'Tinta especial padronizada']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 13,
        'titulo' => '13 · [Intermediario] Paletas, Conta-gotas, Substituição e Harmonia de Cores',
        'desc' => 'Use paletas de cores, Conta-gotas (Prof. Elias), Localizar e Substituir cores e regras de harmonia cromática.',
        'resumo' => 'Missão 13 — Paletas, Conta-gotas, Substituição e Harmonia de Cores

Use paletas de cores, Conta-gotas (Prof. Elias), Localizar e Substituir cores e regras de harmonia cromática.

Dica de Designer & CorelDRAW:
Use a Paleta do Documento na parte inferior para reutilizar exatamente as mesmas cores em todo o projeto.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo Principal · Aula 06: Acabamento Vetorial, Ordenação e Conta-gotas (Prof. Elias)', 'https://www.youtube.com/embed/YjGU2QDu8uw', 'Aula 06 do Prof. Elias Gomes finalizando a vetorização com Conta-gotas, cores e ordenação de camadas.'),
            vid('Vídeo PT-BR · Como usar a paleta de cores do Corel Draw do jeito certo — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/lrnTsf42oSw', 'Aula em Português do Brasil (15 min) sobre Paletas, Conta-gotas, Substituição e Harmonia de Cores. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como substituir cor no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Dxl3pSsWTQY', 'Como substituir cor no Corel Draw? Como mudar a cor de um objeto no corel? Como mudar a cor do fundo no corel? (7 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como localizar e substituir cores no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/MM4s_yedzwA', 'Como substituir varias cores de uma só vez no corel? Como selecionar vários objetos de uma vez corel draw? (12 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Harmonia das Cores: Tipos de Combinações + Sites para Criar Paletas — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Ir8KkOXasyg', 'Harmonia das Cores: Tipos de Combinações + Sites para Criar Paletas (21 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Conta-gotas de Cor', 'Captura a cor exata de qualquer objeto ou foto e aplica com o balde de preenchimento.', 'Ferramenta'),
            flip('Paleta do Documento', 'Barra inferior que armazena automaticamente todas as cores usadas no arquivo atual.', 'Produtividade'),
            flip('Localizar e Substituir Cores', 'Troca uma cor inteira por outra em centenas de objetos de uma só vez.', 'Produtividade'),
            flip('Cores Complementares', 'Cores opostas no círculo cromático que geram alto contraste e destaque.', 'Harmonia'),
            flip('Cores Análogas', 'Cores vizinhas no círculo cromático que transmitem suavidade e unidade visual.', 'Harmonia'),
            flip('Localizar e Substituir', 'Troca uma cor específica por outra em todo o documento de uma só vez.', 'Produtividade'),
            flip('Regra 60-30-10', 'Proporção clássica de design: 60% cor dominante, 30% secundária, 10% destaque.', 'Design'),
            flip('Paletas Personalizadas', 'Crie e salve paletas exclusivas para cada cliente ou identidade visual.', 'Fluxo'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 13 · Paletas, Conta-gotas, Substituição e Harmonia de Cores', [
            q_mcq('Qual ferramenta captura a cor exata de uma referência para aplicar em outro objeto?', ['Lupa', 'Conta-gotas', 'Aparar', 'Envelope'], 1),
            q_input('Como se chamam cores opostas no círculo cromático que geram máximo contraste?', 'Complementares'),
            q_match('Associe:', [['Análogas', 'Vizinhas no círculo cromático'], ['Complementares', 'Opostas no círculo'], ['Paleta do Documento', 'Armazena cores do arquivo']]),
            q_mcq('Qual conceito corresponde a: "Troca uma cor inteira por outra em centenas de objetos de uma só vez."?', ['Conta-gotas de Cor', 'Localizar e Substituir Cores', 'Cores Complementares', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Cores opostas no círculo cromático que geram alto contraste e destaque."?', ['Cores Complementares', 'Paleta do Documento', 'Localizar e Substituir Cores', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 13 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 14,
        'titulo' => '14 · [Intermediario] Degradês (Gradientes) e Acabamentos Metálicos',
        'desc' => 'Crie preenchimentos gradientes lineares, radiais, cônicos, copie degradês de imagens e aplique ouro/prata/cobre.',
        'resumo' => 'Missão 14 — Degradês (Gradientes) e Acabamentos Metálicos

Crie preenchimentos gradientes lineares, radiais, cônicos, copie degradês de imagens e aplique ouro/prata/cobre.

Dica de Designer & CorelDRAW:
Pressione F11 para abrir a caixa completa de Preenchimento Gradiente ou use a tecla G (Preenchimento Interativo).

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar o degradê no corel draw - Efeito Gradiente — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/y6FPDoBY2IA', 'Como usar o efeito gradiente ou o degradê no corel draw? (18 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar o preenchimento gradiente de modo profissional no Corel Draw? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/y8NPzyRb85w', 'Aula em Português do Brasil (14 min) sobre Degradês (Gradientes) e Acabamentos Metálicos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como copiar o degrade de uma imagem no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/RhUshi9ihPA', 'Aula em Português do Brasil (8 min) sobre Degradês (Gradientes) e Acabamentos Metálicos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Pack de gradientes grátis pra usar no Corel. Gradientes de ouro, prata e cobre! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/saKJKuQOoMQ', 'Aula em Português do Brasil (6 min) sobre Degradês (Gradientes) e Acabamentos Metálicos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Tecla G (Preenchimento Interativo)', 'Permite arrastar alças de degradê diretamente sobre o objeto na tela.', 'Atalho'),
            flip('F11', 'Abre a caixa de diálogo de Preenchimento Uniforme e Gradiente.', 'Atalho'),
            flip('Gradiente Linear vs Radial', 'Linear transita em linha reta; Radial irradia do centro para as bordas.', 'Tipos'),
            flip('Efeito Metálico (Ouro/Prata)', 'Criado alternando paradas claras e escuras em um gradiente linear inclinado.', 'Técnica'),
            flip('Copiar Preenchimento', 'Permite copiar o degradê pronto de um objeto para outros rapidamente.', 'Produtividade'),
            flip('Ferramenta Preenchimento (G)', 'Arraste sobre o objeto para criar e ajustar degradês interativamente na tela.', 'Atalho'),
            flip('Degradê Linear vs. Radial', 'Linear segue uma direção reta; Radial irradia do centro para as bordas.', 'Gradiente'),
            flip('Degradê Cônico', 'Cria reflexos circulares perfeitos para simular metais, ouro e cromados.', 'Acabamento'),
            flip('Pontos de Cor Interativos', 'Clique duas vezes na linha do degradê para inserir novas paradas de cor.', 'Técnica'),
            flip('Efeito Metálico Realista', 'Alterna tons claros, médios e escuros em sequência para simular brilho.', 'Design'),
        ],
        'quiz' => quizPack('Quiz 14 · Degradês (Gradientes) e Acabamentos Metálicos', [
            q_mcq('Qual tecla ativa o Preenchimento Interativo para ajustar degradês direto no objeto?', ['D', 'G', 'F10', 'T'], 1),
            q_input('Qual tecla de função abre a janela de Preenchimento Gradiente no CorelDRAW?', 'F11'),
            q_match('Associe:', [['Tecla G', 'Preenchimento Interativo'], ['Radial', 'Degradê do centro às bordas'], ['Metálico', 'Alternância de tons claros/escuros']]),
            q_mcq('Qual conceito corresponde a: "Linear transita em linha reta; Radial irradia do centro para as bordas."?', ['Tecla G (Preenchimento Interativo)', 'Gradiente Linear vs Radial', 'Efeito Metálico (Ouro/Prata)', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Criado alternando paradas claras e escuras em um gradiente linear inclinado."?', ['Efeito Metálico (Ouro/Prata)', 'F11', 'Gradiente Linear vs Radial', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 14 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 15,
        'titulo' => '15 · [Intermediario] Tipografia: Texto Artístico, Parágrafo e Identificação de Fontes',
        'desc' => 'Domine Texto Artístico vs. Texto de Parágrafo, kerning, conversão em curvas (Ctrl+Q) e identificação de fontes.',
        'resumo' => 'Missão 15 — Tipografia: Texto Artístico, Parágrafo e Identificação de Fontes

Domine Texto Artístico vs. Texto de Parágrafo, kerning, conversão em curvas (Ctrl+Q) e identificação de fontes.

Dica de Designer & CorelDRAW:
Antes de enviar uma arte para a gráfica, converta todos os textos em curvas (Ctrl+Q) para não haver substituição de fonte!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo Principal · Projeto Ursinho e Ferramenta Texto (Prof. Elias)', 'https://drive.google.com/file/d/1MXTw185wPjeMC9kuqhuWq4pfnW6p_upk/preview', 'Aula do Prof. Elias Gomes iniciando o novo projeto (Ursinho) e demonstrando a Ferramenta Texto.'),
            vid('Vídeo PT-BR · Como editar textos no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/VqrVuo8lIJw', 'Como editar texto no corel draw? Como justificar texto? Como inserir a letra capitular? Como converter o texto em curvas? (29 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como descobrir a fonte de um logotipo usando a ferramenta WhatTheFont de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ztvY3S6RA5Q', 'Aula em Português do Brasil (8 min) sobre Tipografia: Texto Artístico, Parágrafo e Identificação de Fontes. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('F8 (Ferramenta Texto)', 'Clique simples cria Texto Artístico; clicar e arrastar cria caixa de Texto de Parágrafo.', 'Atalho'),
            flip('Ctrl + Q (Converter em Curvas)', 'Transforma texto editável em vetores puros para que a gráfica não precise ter a fonte instalada.', 'Atalho'),
            flip('Texto Artístico', 'Ideal para títulos, logotipos e frases curtas com aplicação livre de efeitos.', 'Tipografia'),
            flip('Texto de Parágrafo', 'Ideal para blocos longos, colunas, livros e diagramação com fluxo entre caixas.', 'Tipografia'),
            flip('WhatTheFont', 'Ferramenta online para descobrir o nome da fonte usada em uma imagem ou logotipo.', 'Pesquisa'),
            flip('Serifa vs. Sans-Serif', 'Serifadas transmitem tradição/editorial; sem serifa passam modernidade e clareza.', 'Design'),
            flip('Hierarquia Tipográfica', 'Contraste de peso, tamanho e espaçamento para guiar a leitura do usuário.', 'Design'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
            flip('F4 (Enquadrar)', 'Ajusta o zoom para mostrar todos os objetos da página na tela.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 15 · Tipografia: Texto Artístico, Parágrafo e Identificação de Fontes', [
            q_mcq('Como criar uma caixa de Texto de Parágrafo com a ferramenta Texto (F8)?', ['Apenas um clique simples', 'Clicando e arrastando para formar uma caixa', 'Pressionando Ctrl+Q', 'Usando PowerClip'], 1),
            q_input('Qual atalho converte textos em curvas antes de fechar o arquivo para a gráfica?', 'Ctrl+Q'),
            q_match('Associe:', [['F8', 'Ferramenta Texto'], ['Ctrl + Q', 'Converter em Curvas'], ['WhatTheFont', 'Identificar fonte de imagem']]),
            q_mcq('Qual conceito corresponde a: "Ideal para títulos, logotipos e frases curtas com aplicação livre de efeitos."?', ['F8 (Ferramenta Texto)', 'Texto Artístico', 'Texto de Parágrafo', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Ideal para blocos longos, colunas, livros e diagramação com fluxo entre caixas."?', ['Texto de Parágrafo', 'Ctrl + Q (Converter em Curvas)', 'Texto Artístico', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 15 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 16,
        'titulo' => '16 · [Intermediario] Texto ao Caminho, Redesenho de Fontes e Lettering',
        'desc' => 'Ajuste textos em círculos e curvas, distribua objetos ao caminho e redesenhe letras e logotipos tipográficos.',
        'resumo' => 'Missão 16 — Texto ao Caminho, Redesenho de Fontes e Lettering

Ajuste textos em círculos e curvas, distribua objetos ao caminho e redesenhe letras e logotipos tipográficos.

Dica de Designer & CorelDRAW:
Após usar Ajustar Texto ao Caminho, use Ctrl+K (Separar) se quiser mover ou apagar o círculo-guia sem apagar o texto.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como colocar texto em circulo no Corel Draw (fácil) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/9sHZyIBH0jc', 'Aula em Português do Brasil (14 min) sobre Texto ao Caminho, Redesenho de Fontes e Lettering. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como ajustar objetos ao caminho no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/cqW1hBvtXNc', 'Aula em Português do Brasil (11 min) sobre Texto ao Caminho, Redesenho de Fontes e Lettering. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como redesenhar fontes no Corel de modo fácil e rápido — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/EIbbAETFQpE', 'Como redesenhar fontes no Corel de modo fácil e rápido? Como refazer fontes no Corel? (17 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como redesenhar letras e fontes no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/nRKbjWdgXe0', 'Aula em Português do Brasil (23 min) sobre Texto ao Caminho, Redesenho de Fontes e Lettering. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Ajustar Texto ao Caminho', 'Menu Texto > Ajustar texto ao caminho: adapta letras em círculos, arcos e ondas.', 'Tipografia'),
            flip('Espelhar Texto no Caminho', 'Botões na Barra de Propriedades para deixar o texto legível na parte inferior do círculo.', 'Técnica'),
            flip('Ctrl + K após Caminho', 'Separa o texto da curva-base mantendo o formato curvado.', 'Atalho'),
            flip('Redesenho de Letras', 'Vetorização manual com Bézier e Forma quando a fonte original não existe ou é customizada.', 'Vetorização'),
            flip('Ajustar Objetos ao Caminho', 'Docker para distribuir ícones ou ornamentos ao longo de uma curva.', 'Efeitos'),
            flip('Separar Texto (Ctrl + K)', 'Desvincula o texto da curva guia para edição independente.', 'Atalho'),
            flip('Kerning e Tracking', 'Ajuste fino de espaçamento entre pares de letras (F10 no texto).', 'Tipografia'),
            flip('Redesenho de Fonte', 'Técnica de vetorizar letras personalizadas com Bézier e Forma (F10).', 'Lettering'),
            flip('Converter Texto em Curvas', 'Garante que o arquivo abra igual em qualquer gráfica sem instalar a fonte.', 'Pré-Impressão'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 16 · Texto ao Caminho, Redesenho de Fontes e Lettering', [
            q_mcq('Qual menu usamos para curvar um texto ao redor de um círculo no CorelDRAW?', ['Efeitos > Mistura', 'Texto > Ajustar texto ao caminho', 'Bitmaps > Rastrear', 'Arquivo > Importar'], 1),
            q_input('Qual atalho separa o texto ajustado da linha-guia mantendo a curvatura?', 'Ctrl+K'),
            q_match('Associe:', [['Ajustar ao Caminho', 'Texto em círculo/onda'], ['Ctrl + K', 'Separar texto da curva'], ['Espelhar Texto', 'Corrigir leitura na base do círculo']]),
            q_mcq('Qual conceito corresponde a: "Separa o texto da curva-base mantendo o formato curvado."?', ['Ajustar Texto ao Caminho', 'Ctrl + K após Caminho', 'Redesenho de Letras', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Vetorização manual com Bézier e Forma quando a fonte original não existe ou é customizada."?', ['Redesenho de Letras', 'Espelhar Texto no Caminho', 'Ctrl + K após Caminho', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 16 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 04 · Avaliação dos Módulos 13 a 16', [
            q_mcq('Qual ferramenta captura a cor exata de uma referência para aplicar em outro objeto?', ['Lupa', 'Conta-gotas', 'Aparar', 'Envelope'], 1),
            q_input('Como se chamam cores opostas no círculo cromático que geram máximo contraste?', 'Complementares'),
            q_match('Associe:', [['Análogas', 'Vizinhas no círculo cromático'], ['Complementares', 'Opostas no círculo'], ['Paleta do Documento', 'Armazena cores do arquivo']]),
            q_mcq('Qual tecla ativa o Preenchimento Interativo para ajustar degradês direto no objeto?', ['D', 'G', 'F10', 'T'], 1),
            q_input('Qual tecla de função abre a janela de Preenchimento Gradiente no CorelDRAW?', 'F11'),
            q_match('Associe:', [['Tecla G', 'Preenchimento Interativo'], ['Radial', 'Degradê do centro às bordas'], ['Metálico', 'Alternância de tons claros/escuros']]),
            q_mcq('Como criar uma caixa de Texto de Parágrafo com a ferramenta Texto (F8)?', ['Apenas um clique simples', 'Clicando e arrastando para formar uma caixa', 'Pressionando Ctrl+Q', 'Usando PowerClip'], 1),
            q_input('Qual atalho converte textos em curvas antes de fechar o arquivo para a gráfica?', 'Ctrl+Q'),
            q_match('Associe:', [['F8', 'Ferramenta Texto'], ['Ctrl + Q', 'Converter em Curvas'], ['WhatTheFont', 'Identificar fonte de imagem']]),
            q_mcq('Qual menu usamos para curvar um texto ao redor de um círculo no CorelDRAW?', ['Efeitos > Mistura', 'Texto > Ajustar texto ao caminho', 'Bitmaps > Rastrear', 'Arquivo > Importar'], 1),
            q_input('Qual atalho separa o texto ajustado da linha-guia mantendo a curvatura?', 'Ctrl+K'),
            q_match('Associe:', [['Ajustar ao Caminho', 'Texto em círculo/onda'], ['Ctrl + K', 'Separar texto da curva'], ['Espelhar Texto', 'Corrigir leitura na base do círculo']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 17,
        'titulo' => '17 · [Intermediario] PowerClip, Pop-Out 3D e Enquadramento de Fotos',
        'desc' => 'Coloque fotos dentro de formas vetoriais, crie efeitos de imagem saindo do objeto e molduras personalizadas.',
        'resumo' => 'Missão 17 — PowerClip, Pop-Out 3D e Enquadramento de Fotos

Coloque fotos dentro de formas vetoriais, crie efeitos de imagem saindo do objeto e molduras personalizadas.

Dica de Designer & CorelDRAW:
Segure Ctrl e clique no PowerClip para entrar rapidamente no modo de edição sem precisar usar o menu.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar o Power Clip no Corel Draw?  Inserir uma foto num quadro fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/vBV1PpCg9ug', 'Como inserir uma foto ou imagem dentro de um quadro? Como usar o powerclip? (9 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer efeito de imagem saindo de objeto no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/lYxoqhEiwB4', 'Aula em Português do Brasil (8 min) sobre PowerClip, Pop-Out 3D e Enquadramento de Fotos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como ganhar dinheiro fazendo molduras personalizadas para o Canva no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/v5zXQXKpwt8', 'Aula em Português do Brasil (14 min) sobre PowerClip, Pop-Out 3D e Enquadramento de Fotos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('PowerClip Dentro', 'Objeto > PowerClip > Colocar dentro do recipiente: mascara fotos dentro de qualquer vetor.', 'Recurso'),
            flip('Ctrl + Clique no PowerClip', 'Atalho rápido para entrar e editar o conteúdo interno do PowerClip.', 'Atalho'),
            flip('Extrair Conteúdo', 'Remove a foto de dentro do recipiente PowerClip mantendo ambos intactos.', 'Edição'),
            flip('Efeito Pop-Out 3D', 'Combina PowerClip na base com parte recortada sobreposta acima da borda.', 'Técnica'),
            flip('Centralizar Conteúdo', 'Opção para centralizar automaticamente a imagem colocada no recipiente.', 'Configuração'),
            flip('Editar PowerClip', 'Segure Ctrl e clique no objeto para editar o conteúdo interno rapidamente.', 'Atalho'),
            flip('Ajuste Proporcional', 'Centralizar, Preencher Quadro ou Ajustar Proporcionalmente dentro do PowerClip.', 'Propriedade'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
            flip('F4 (Enquadrar)', 'Ajusta o zoom para mostrar todos os objetos da página na tela.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 17 · PowerClip, Pop-Out 3D e Enquadramento de Fotos', [
            q_mcq('Qual recurso do CorelDRAW coloca uma foto dentro de uma forma vetorial de modo não-destrutivo?', ['Aparar', 'PowerClip', 'PowerTRACE', 'Envelope'], 1),
            q_input('Qual tecla seguramos ao clicar em um PowerClip para entrar rapidamente na edição interna?', 'Ctrl'),
            q_match('Associe:', [['PowerClip', 'Mascara foto dentro de vetor'], ['Pop-Out 3D', 'Elemento saindo da moldura'], ['Extrair Conteúdo', 'Retira foto do recipiente']]),
            q_mcq('Qual conceito corresponde a: "Remove a foto de dentro do recipiente PowerClip mantendo ambos intactos."?', ['PowerClip Dentro', 'Extrair Conteúdo', 'Efeito Pop-Out 3D', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Combina PowerClip na base com parte recortada sobreposta acima da borda."?', ['Efeito Pop-Out 3D', 'Ctrl + Clique no PowerClip', 'Extrair Conteúdo', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 17 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 18,
        'titulo' => '18 · [Intermediario] Contornos, Sombras, Block Shadow e Transparência',
        'desc' => 'Configure Caneta de Contorno (F12), Contorno Interativo, Sombra Projetada, Block Shadow e Transparência.',
        'resumo' => 'Missão 18 — Contornos, Sombras, Block Shadow e Transparência

Configure Caneta de Contorno (F12), Contorno Interativo, Sombra Projetada, Block Shadow e Transparência.

Dica de Designer & CorelDRAW:
Sempre marque \'Escalar com objeto\' na Caneta de Contorno (F12) para que a borda não fique grossa ou fina demais ao redimensionar um logo!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar contornos no CorelDraw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/GutmyBGNBj4', 'Como usar fios e contorno no corel draw? Como engrossar uma linha? Como fazer linha pontilhada no Corel Draw? (25 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar a ferramenta de contorno no CorelDraw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/UivwxhyAUVQ', 'Como usar o efeito de contorno no corel draw? Como fazer no corel? (8 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar sombra projetada no Coreldraw (Fácil) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/cWUNm-QwQBM', 'Aula em Português do Brasil (16 min) sobre Contornos, Sombras, Block Shadow e Transparência. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar ferramenta Bloquear Sombra no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/4_HkX_l8XW4', 'Como usar a ferramenta Bloquear Sombra no Corel Draw? Pra que serve a ferramenta bloquear sombra no corel? (8 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar transparência no CorelDraw - Fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/osdIcLApM88', 'Como usar o efeito transparência no corel draw? Como deixar uma foto em marca d\'água? Como deixar uma imagem transparente? (18 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('F12 (Caneta de Contorno)', 'Configura espessura, cor, cantos arredondados e \'Escalar com objeto\'.', 'Atalho'),
            flip('Escalar com Objeto', 'Opção crucial em F12 que mantém a proporção da espessura do contorno ao ampliar/reduzir.', 'Regra de Ouro'),
            flip('Contorno Interativo', 'Cria cópias concêntricas internas ou externas (ótimo para bordas de adesivos e letreiros).', 'Efeitos'),
            flip('Sombra Projetada', 'Gera sombra suave realista; pode ser separada do objeto com Ctrl+K.', 'Efeitos'),
            flip('Bloquear Sombra (Block Shadow)', 'Cria sombra sólida vetorial estilo retrô/3D ideal para recorte e estamparia.', 'Efeitos'),
            flip('Escala com Objeto', 'Opção essencial no F12 para o contorno aumentar/diminuir junto com o desenho.', 'Pré-Impressão'),
            flip('Sombra (Drop Shadow)', 'Adiciona sombra projetada com controle de opacidade, desfoque e direção.', 'Efeito'),
            flip('Block Shadow', 'Cria sombra sólida vetorial ideal para serigrafia, recorte e lettering.', 'Efeito'),
            flip('Transparência Uniforme / Gradiente', 'Mescla objetos suavemente sobre fundos usando modos de mesclagem.', 'Efeito'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 18 · Contornos, Sombras, Block Shadow e Transparência', [
            q_mcq('Qual opção na janela da Caneta de Contorno (F12) evita que a borda distorça ao redimensionar o logo?', ['Atrás do preenchimento', 'Escalar com objeto', 'Overprint', 'Sem preenchimento'], 1),
            q_input('Qual tecla de função abre a janela da Caneta de Contorno?', 'F12'),
            q_match('Associe:', [['F12', 'Caneta de Contorno'], ['Block Shadow', 'Sombra vetorial sólida'], ['Transparência', 'Degradê de opacidade']]),
            q_mcq('Qual conceito corresponde a: "Cria cópias concêntricas internas ou externas (ótimo para bordas de adesivos e letreiros)."?', ['F12 (Caneta de Contorno)', 'Contorno Interativo', 'Sombra Projetada', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Gera sombra suave realista; pode ser separada do objeto com Ctrl+K."?', ['Sombra Projetada', 'Escalar com Objeto', 'Contorno Interativo', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 18 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 19,
        'titulo' => '19 · [Intermediario] Remoção de Fundo de Imagens no CorelDRAW + remove.bg',
        'desc' => 'Aprenda a remover fundos de imagens com Máscara de Cor de Bitmap, recorte Bézier+PowerClip, corte e remove.bg.',
        'resumo' => 'Missão 19 — Remoção de Fundo de Imagens no CorelDRAW + remove.bg

Aprenda a remover fundos de imagens com Máscara de Cor de Bitmap, recorte Bézier+PowerClip, corte e remove.bg.

Dica de Designer & CorelDRAW:
Para fundos simples e lisos, use Máscara de Cor de Bitmap no CorelDRAW; para cabelos e fotos complexas, use o remove.bg e importe o PNG transparente!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar a máscara de bitmap do Corel para remover o fundo de uma imagem — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/tUIBPHfxQic', 'Aula em Português do Brasil (8 min) sobre Remoção de Fundo de Imagens no CorelDRAW + remove.bg. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como remover o fundo de uma foto usando uma gambiarra no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/hnSaStr07sQ', 'Aula em Português do Brasil (6 min) sobre Remoção de Fundo de Imagens no CorelDRAW + remove.bg. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Recortar uma imagem no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/I1EC-F5Q70g', 'Aula em Português do Brasil (7 min) sobre Remoção de Fundo de Imagens no CorelDRAW + remove.bg. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Remova o Fundo de Qualquer Imagem Grátis com Esta Ferramenta! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/qD2MLyUtlyU', 'Remova o Fundo de Qualquer Imagem Grátis com Esta Ferramenta! (2 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Máscara de Cor de Bitmap', 'Bitmaps > Máscara de cor de bitmap: oculta cores sólidas de fundo diretamente no CorelDRAW.', 'CorelDRAW'),
            flip('remove.bg', 'Ferramenta web com IA que remove fundos complexos em segundos gerando PNG transparente.', 'Web / IA'),
            flip('Bézier + PowerClip', 'Técnica manual mais precisa para recortar produtos de contornos rígidos em alta resolução.', 'Técnica'),
            flip('Ferramenta Cortar (Crop)', 'Remove áreas externas indesejadas de fotos e bitmaps rapidamente.', 'Ferramenta'),
            flip('PNG Transparente', 'Formato ideal para importar imagens já recortadas no remove.bg para o CorelDRAW.', 'Fluxo'),
            flip('Laboratório de Recorte', 'Recurso nativo do Corel PHOTO-PAINT para recortar cabelos e bordas complexas.', 'Recorte'),
            flip('Máscara Vetorial (Bézier + PowerClip)', 'Técnica de recorte cirúrgico manual para produtos e embalagens.', 'Técnica'),
            flip('Sombra de Contato', 'Adicione uma elipse suave abaixo do objeto recortado para integrá-lo ao cenário.', 'Design'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 19 · Remoção de Fundo de Imagens no CorelDRAW + remove.bg', [
            q_mcq('Qual recurso nativo do CorelDRAW oculta rapidamente um fundo de cor sólida em um bitmap?', ['PowerTRACE', 'Máscara de Cor de Bitmap', 'Envelope', 'Impressão Mesclada'], 1),
            q_input('Qual site é usado no curso para remover fundos de fotos complexas com 1 clique antes de importar no Corel?', 'remove.bg'),
            q_match('Associe:', [['remove.bg', 'Remoção rápida por IA'], ['Máscara de Cor de Bitmap', 'Ocultar fundo sólido no Corel'], ['Bézier + PowerClip', 'Recorte manual vetorial preciso']]),
            q_mcq('Qual conceito corresponde a: "Técnica manual mais precisa para recortar produtos de contornos rígidos em alta resolução."?', ['Máscara de Cor de Bitmap', 'Bézier + PowerClip', 'Ferramenta Cortar (Crop)', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Remove áreas externas indesejadas de fotos e bitmaps rapidamente."?', ['Ferramenta Cortar (Crop)', 'remove.bg', 'Bézier + PowerClip', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 19 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 20,
        'titulo' => '20 · [Intermediario] Efeitos Avançados: Mistura, Distorção, Envelope e Extrusão 3D',
        'desc' => 'Crie transições com Mistura (Blend), deformações com Envelope e Distorção, e profundidade com Extrusão 3D.',
        'resumo' => 'Missão 20 — Efeitos Avançados: Mistura, Distorção, Envelope e Extrusão 3D

Crie transições com Mistura (Blend), deformações com Envelope e Distorção, e profundidade com Extrusão 3D.

Dica de Designer & CorelDRAW:
Use Envelope em textos e logotipos para encaixá-los em bandeiras, escudos, círculos ou perspectivas.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar a ferramenta de mistura do Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/tzK4guc5npg', 'Aula em Português do Brasil (11 min) sobre Efeitos Avançados: Mistura, Distorção, Envelope e Extrusão 3D. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar a Ferramenta de Distorção no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/wyIL2JfvTqs', 'Como usar a ferramenta de distorção no corel draw? Pra que serve a ferramenta de distorção no corel? (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar ferramenta envelope no CorelDraw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/UEYUcMogTDQ', 'Como usar a ferramenta de envelope no corel draw? Pra que serve a ferramenta de envelope no corel? (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar ferramenta de extrusão no CorelDraw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ZvNIHwzcuB0', 'Como usar a ferramenta de extrusão no corel draw? Pra que serve a ferramenta de extrusão no corel? (17 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Efeitos 3D no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/E-B1O0MSKkI', 'Como usar efeitos 3D Corel Draw? Pra que servem efeitos 3D no corel? (15 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Mistura (Blend)', 'Gera passos intermediários de forma e cor entre dois objetos distintos.', 'Efeitos'),
            flip('Envelope (Ctrl+F7)', 'Deforma textos e vetores puxando nós de uma grade envoltória.', 'Efeitos'),
            flip('Distorção', 'Aplica efeitos Empurrar/Puxar, Zíper ou Torcer em formas vetoriais.', 'Efeitos'),
            flip('Extrusão', 'Projeta profundidade 3D vetorial com ponto de fuga, iluminação e chanfro.', '3D'),
            flip('Ctrl + K em Efeitos', 'Separa o grupo de efeito (Mistura, Extrusão, Sombra) para edição individual.', 'Atalho'),
            flip('Envelope', 'Deforma vetores e textos como se estivessem sobre uma malha elástica.', 'Efeito'),
            flip('Extrusão Vetorial', 'Simula volume 3D com ponto de fuga, bisel e iluminação sobre formas 2D.', 'Efeito 3D'),
            flip('Distorção (Empurrar/Zíper/Torcer)', 'Transforma formas simples em selos, explosões e padrões orgânicos.', 'Efeito'),
            flip('Separar Grupo de Efeito (Ctrl + K)', 'Converte o efeito dinâmico em objetos independentes para edição final.', 'Atalho'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 20 · Efeitos Avançados: Mistura, Distorção, Envelope e Extrusão 3D', [
            q_mcq('Qual ferramenta cria uma sequência gradual de formas e cores intermediárias entre dois objetos?', ['PowerClip', 'Mistura (Blend)', 'Conta-gotas', 'Aparar'], 1),
            q_input('Qual ferramenta projeta profundidade 3D vetorial com ponto de fuga no CorelDRAW?', 'Extrusao'),
            q_match('Associe:', [['Mistura', 'Transição entre objetos'], ['Envelope', 'Deforma texto dentro de forma'], ['Extrusão', 'Profundidade 3D vetorial']]),
            q_mcq('Qual conceito corresponde a: "Aplica efeitos Empurrar/Puxar, Zíper ou Torcer em formas vetoriais."?', ['Mistura (Blend)', 'Distorção', 'Extrusão', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Projeta profundidade 3D vetorial com ponto de fuga, iluminação e chanfro."?', ['Extrusão', 'Envelope (Ctrl+F7)', 'Distorção', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 20 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 05 · Avaliação dos Módulos 17 a 20', [
            q_mcq('Qual recurso do CorelDRAW coloca uma foto dentro de uma forma vetorial de modo não-destrutivo?', ['Aparar', 'PowerClip', 'PowerTRACE', 'Envelope'], 1),
            q_input('Qual tecla seguramos ao clicar em um PowerClip para entrar rapidamente na edição interna?', 'Ctrl'),
            q_match('Associe:', [['PowerClip', 'Mascara foto dentro de vetor'], ['Pop-Out 3D', 'Elemento saindo da moldura'], ['Extrair Conteúdo', 'Retira foto do recipiente']]),
            q_mcq('Qual opção na janela da Caneta de Contorno (F12) evita que a borda distorça ao redimensionar o logo?', ['Atrás do preenchimento', 'Escalar com objeto', 'Overprint', 'Sem preenchimento'], 1),
            q_input('Qual tecla de função abre a janela da Caneta de Contorno?', 'F12'),
            q_match('Associe:', [['F12', 'Caneta de Contorno'], ['Block Shadow', 'Sombra vetorial sólida'], ['Transparência', 'Degradê de opacidade']]),
            q_mcq('Qual recurso nativo do CorelDRAW oculta rapidamente um fundo de cor sólida em um bitmap?', ['PowerTRACE', 'Máscara de Cor de Bitmap', 'Envelope', 'Impressão Mesclada'], 1),
            q_input('Qual site é usado no curso para remover fundos de fotos complexas com 1 clique antes de importar no Corel?', 'remove.bg'),
            q_match('Associe:', [['remove.bg', 'Remoção rápida por IA'], ['Máscara de Cor de Bitmap', 'Ocultar fundo sólido no Corel'], ['Bézier + PowerClip', 'Recorte manual vetorial preciso']]),
            q_mcq('Qual ferramenta cria uma sequência gradual de formas e cores intermediárias entre dois objetos?', ['PowerClip', 'Mistura (Blend)', 'Conta-gotas', 'Aparar'], 1),
            q_input('Qual ferramenta projeta profundidade 3D vetorial com ponto de fuga no CorelDRAW?', 'Extrusao'),
            q_match('Associe:', [['Mistura', 'Transição entre objetos'], ['Envelope', 'Deforma texto dentro de forma'], ['Extrusão', 'Profundidade 3D vetorial']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 21,
        'titulo' => '21 · [Intermediario] PowerTRACE: Rastreio e Vetorização Automática de Bitmaps',
        'desc' => 'Transforme imagens pixeladas em vetores com Rastrear Bitmap, PowerTRACE 4x mais rápido e limpeza de imagem.',
        'resumo' => 'Missão 21 — PowerTRACE: Rastreio e Vetorização Automática de Bitmaps

Transforme imagens pixeladas em vetores com Rastrear Bitmap, PowerTRACE 4x mais rápido e limpeza de imagem.

Dica de Designer & CorelDRAW:
No PowerTRACE, use \'Rastreio do Contorno > Logotipo\' ou \'Logotipo Detalhado\' e marque \'Remover cor de fundo\' para resultados mais limpos.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar Rastrear Bitmap no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/OeLQ9BZjEWE', 'Como rastrear um bitmap no Corel Draw? Como redesenhar um logotipo no corel? Pra que serve rastrear bitmap no corel? (19 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · CORELDRAW 2026: NOVA ATUALIZAÇÃO! Text-to-Vector, PowerTRACE 4X MAIS RÁPIDO e MUITO MAIS — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/xud-wXc1-3s', 'CORELDRAW 2026: NOVA ATUALIZAÇÃO! Text-to-Vector, PowerTRACE 4X MAIS RÁPIDO e MUITO MAIS (20 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Melhorar a Qualidade de um Desenho no CorelDRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/oWjAjyjkAyE', 'Como Melhorar a Qualidade de um Desenho no CorelDRAW (4 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como melhorar a qualidade de um desenho no Corel fácil! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/wwxZMGFdclI', 'Como melhorar a qualidade de um desenho no Corel fácil! (3 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como melhorar a qualidade de uma imagem no Corel — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/-gQkMApy81Y', 'Como melhorar a qualidade de uma imagem no Corel (3 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('PowerTRACE', 'Motor do CorelDRAW que converte imagens bitmap (JPG/PNG) em curvas vetoriais editáveis.', 'Vetorização'),
            flip('Rastreio do Contorno > Logotipo', 'Modo ideal do PowerTRACE para marcas com cores sólidas e bordas definidas.', 'Configuração'),
            flip('Suavização de Cantos', 'Controle no PowerTRACE que evita curvas serrilhadas ou excesso de nós.', 'Ajuste'),
            flip('Remover Fundo no Rastreio', 'Exclui automaticamente o branco do fundo já durante a vetorização.', 'Produtividade'),
            flip('Limitação com Degradês', 'PowerTRACE funciona melhor em cores chapadas; degradês geram muitas faixas de nós.', 'Boas Práticas'),
            flip('Rastreio por Contorno (Logotipo)', 'Modo ideal do PowerTRACE para marcas, ícones e artes com cores chapadas.', 'Configuração'),
            flip('Controle de Detalhe e Suavização', 'Equilibra fidelidade da imagem contra excesso de nós vetoriais.', 'Propriedade'),
            flip('Remover Cor de Fundo', 'Opção dentro do PowerTRACE que já limpa o branco ao redor do vetor.', 'Recurso'),
            flip('Limpeza Pós-Rastreio', 'Soldar cores iguais e reduzir nós com F10 deixa o vetor leve para corte.', 'Boas Práticas'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 21 · PowerTRACE: Rastreio e Vetorização Automática de Bitmaps', [
            q_mcq('Qual ferramenta automática do CorelDRAW converte um bitmap em curvas vetoriais?', ['PowerClip', 'PowerTRACE (Rastrear Bitmap)', 'Impressão Mesclada', 'Block Shadow'], 1),
            q_input('Qual tipo de preenchimento costuma gerar mais faixas e excesso de nós no PowerTRACE?', 'Degrade'),
            q_match('Associe:', [['PowerTRACE', 'Rastreio automático'], ['Logotipo Detalhado', 'Predefinição para marcas'], ['Remover Fundo', 'Exclui branco no rastreio']]),
            q_mcq('Qual conceito corresponde a: "Controle no PowerTRACE que evita curvas serrilhadas ou excesso de nós."?', ['PowerTRACE', 'Suavização de Cantos', 'Remover Fundo no Rastreio', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Exclui automaticamente o branco do fundo já durante a vetorização."?', ['Remover Fundo no Rastreio', 'Rastreio do Contorno > Logotipo', 'Suavização de Cantos', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 21 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 22,
        'titulo' => '22 · [Intermediario] Vetorização Manual de Logotipos, Esboços e Recorte',
        'desc' => 'Refaça logotipos pixelados manualmente com perfeição, vetorize esboços e transforme logos ruins em vetores profissionais.',
        'resumo' => 'Missão 22 — Vetorização Manual de Logotipos, Esboços e Recorte

Refaça logotipos pixelados manualmente com perfeição, vetorize esboços e transforme logos ruins em vetores profissionais.

Dica de Designer & CorelDRAW:
Sempre bloqueie a imagem de referência (clique direito > Bloquear) antes de começar a redesenhar um logotipo por cima.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como refazer um logotipo no corel draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/OiWzV5Hsr3o', 'Como vetorizar um logo no Corel Draw? Como redesenhar um logotipo no corel? Pra que serve rastrear objetos no corel? (20 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Redesenhar um logotipo no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/pnKdg77B_8E', 'Aula em Português do Brasil (9 min) sobre Vetorização Manual de Logotipos, Esboços e Recorte. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como vetorizar esboço de logotipo no Corel de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/XMj3erKOZVE', 'Aula em Português do Brasil (9 min) sobre Vetorização Manual de Logotipos, Esboços e Recorte. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como vetorizar um esboço de logotipo no Corel — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/1k0-uvmoxWc', 'Como Transformar um Esboço em um Desenho Vetorial Profissional! (4 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Logo pixelado vs Profissional: Como resolver rápido — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/PmcJke5qmUo', 'Logo pixelado vs Profissional: Como resolver rápido (3 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Bloquear Referência', 'Impede que a imagem de guia se mova enquanto você traça por cima com Bézier.', 'Fluxo'),
            flip('Exibir Aramado', 'Mostra apenas os contornos vetoriais puros, ótimo para conferir nós e sobreposições.', 'Visualização'),
            flip('Redução de Nós', 'Na Ferramenta Forma (F10), selecione nós e use \'Reduzir nós\' para limpar o vetor.', 'Limpeza'),
            flip('Simetria no Redesenho', 'Desenhe apenas metade de um logo simétrico, duplique, espelhe e solde!', 'Técnica'),
            flip('Logo Pixelado vs Vetor', 'Vetorização manual garante bordas nítidas e cores exatas para qualquer impressão.', 'Qualidade'),
            flip('Bloqueio de Referência', 'Clique direito > Bloquear na imagem guia impede que ela saia do lugar.', 'Fluxo'),
            flip('Transparência na Guia', 'Reduzir a opacidade do esboço facilita enxergar os nós da Bézier por cima.', 'Técnica'),
            flip('Simetria Espelhada', 'Desenhe metade do logotipo simétrico, duplique, espelhe e solde.', 'Produtividade'),
            flip('Menos Nós, Curva Melhor', 'Vetores profissionais usam o mínimo de nós possível nos pontos extremos.', 'Regra de Ouro'),
            flip('Teste em P&B', 'Todo bom logotipo deve funcionar perfeitamente em preto e branco puro.', 'Identidade Visual'),
        ],
        'quiz' => quizPack('Quiz 22 · Vetorização Manual de Logotipos, Esboços e Recorte', [
            q_mcq('O que devemos fazer com a imagem de referência antes de redesenhar um logo por cima?', ['Aplicar Extrusão', 'Bloquear o objeto', 'Exportar em JPG', 'Converter em texto'], 1),
            q_input('Qual modo de visualização mostra apenas as linhas vetoriais sem preenchimentos?', 'Aramado'),
            q_match('Associe:', [['Bloquear', 'Fixa a referência no fundo'], ['Aramado', 'Mostra apenas linhas vetoriais'], ['Espelhar + Soldar', 'Acelera logos simétricos']]),
            q_mcq('Qual conceito corresponde a: "Na Ferramenta Forma (F10), selecione nós e use \'Reduzir nós\' para limpar o vetor."?', ['Bloquear Referência', 'Redução de Nós', 'Simetria no Redesenho', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Desenhe apenas metade de um logo simétrico, duplique, espelhe e solde!"?', ['Simetria no Redesenho', 'Exibir Aramado', 'Redução de Nós', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 22 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 23,
        'titulo' => '23 · [Intermediario] Projeto Prático: Desenho Vetorial do Zero (4 Partes)',
        'desc' => 'Série prática em 4 etapas: construção de formas, detalhamento, pintura com gradientes e acabamento 3D.',
        'resumo' => 'Missão 23 — Projeto Prático: Desenho Vetorial do Zero (4 Partes)

Série prática em 4 etapas: construção de formas, detalhamento, pintura com gradientes e acabamento 3D.

Dica de Designer & CorelDRAW:
Divida ilustrações complexas em camadas lógicas: esboço bloqueado, contorno base, preenchimentos, sombras e brilhos.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como fazer um desenho simples no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/iyE6wYQA9e0', 'Como fazer um desenho simples no Corel? Como desenhar no Corel Draw? (26 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um desenho simples no Corel Draw de modo fácil - Parte 2 — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/rPXVp3SJ-vQ', 'Como fazer um desenho simples no Corel? Como desenhar no Corel Draw? (18 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um desenho com pintura gradiente no Corel Draw de modo fácil - PARTE 3 — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/eTV1_1tmrYI', 'Como fazer um desenho com pintura gradiente no Corel Draw? (13 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um desenho com efeito 3D no Corel Draw de modo fácil - PARTE 4 — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Ol1AYfUrep0', 'Como fazer um desenho com efeito 3D no corel draw de modo fácil - PARTE 4 (13 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Blocagem de Formas', 'Primeira etapa da ilustração: montar a silhueta geral com formas simples e curvas.', 'Metodologia'),
            flip('Luz e Sombra', 'Camadas com transparência ou tons mais escuros/claros dão volume à ilustração 2D.', 'Acabamento'),
            flip('Ordenação de Camadas', 'Organizar cada parte do desenho (fundo, corpo, detalhes) evita confusão na pintura.', 'Organização'),
            flip('Gradientes na Pintura', 'Substituir cores chapadas por degradês suaves cria profundidade profissional.', 'Pintura'),
            flip('Agrupamento por Partes', 'Agrupar (Ctrl+G) olhos, cabeça e corpo facilita ajustes finais de proporção.', 'Produtividade'),
            flip('Planejamento por Camadas', 'Separe rascunho, linhas principais, preenchimentos e sombras em camadas.', 'Organização'),
            flip('Ordem de Empilhamento', 'Use Ctrl+PageUp/PageDown para posicionar sobreposições com precisão.', 'Atalho'),
            flip('Luz e Sombra Vetorial', 'Crie formas secundárias mais claras e escuras com PowerClip para volume.', 'Ilustração'),
            flip('Paleta Restrita', 'Definir 4 a 6 cores base antes de colorir mantém harmonia na ilustração.', 'Design'),
            flip('Revisão em Aramado (Wireframe)', 'Modo Exibir > Aramado revela linhas soltas ou nós duplicados ocultos.', 'Diagnóstico'),
        ],
        'quiz' => quizPack('Quiz 23 · Projeto Prático: Desenho Vetorial do Zero (4 Partes)', [
            q_mcq('Qual é a melhor ordem de trabalho em uma ilustração vetorial completa?', ['Pintar antes de desenhar', 'Blocagem -> Traçado -> Pintura -> Luz/Sombra', 'Exportar antes de vetorizar', 'Usar apenas 1 camada'], 1),
            q_input('Qual efeito ajuda a criar transições suaves de volume na pintura vetorial?', 'Gradiente'),
            q_match('Associe:', [['Blocagem', 'Formas iniciais da silhueta'], ['Luz e Sombra', 'Volume e profundidade'], ['Ctrl + G', 'Agrupar partes do desenho']]),
            q_mcq('Qual conceito corresponde a: "Organizar cada parte do desenho (fundo, corpo, detalhes) evita confusão na pintura."?', ['Blocagem de Formas', 'Ordenação de Camadas', 'Gradientes na Pintura', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Substituir cores chapadas por degradês suaves cria profundidade profissional."?', ['Gradientes na Pintura', 'Luz e Sombra', 'Ordenação de Camadas', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 23 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 24,
        'titulo' => '24 · [Intermediario] Projeto Prático Completo: Vetorizando o Ursinho + Ilustração',
        'desc' => 'Acompanhe a aula completa do Prof. Elias vetorizando o Ursinho do zero e reforce com pintura vetorial em PT-BR.',
        'resumo' => 'Missão 24 — Projeto Prático Completo: Vetorizando o Ursinho + Ilustração

Acompanhe a aula completa do Prof. Elias vetorizando o Ursinho do zero e reforce com pintura vetorial em PT-BR.

Dica de Designer & CorelDRAW:
Use Elipses, Bézier, Aparar/Soldar e Conta-gotas combinados para vetorizar personagens com traços limpos e expressivos.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo Principal · Aula 09: Desenhando o Ursinho do Zero (Prof. Elias)', 'https://drive.google.com/file/d/1KlwjkOa2Lt_vPPHK7AKWnHHGzp24lLjF/preview', 'Projeto prático completo conduzido pelo Prof. Elias Gomes vetorizando o Ursinho passo a passo.'),
            vid('Vídeo PT-BR · Como fazer um desenho e pintar no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Q_aI0D5Gqro', 'Como fazer um desenho e pintar no Corel Draw de modo fácil? Como desenhar no Corel. (28 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Projeto Ursinho', 'Vetorização completa de personagem combinando elipses, Bézier, booleanas e pintura.', 'Projeto'),
            flip('Olhos e Expressão', 'Pequenos círculos brancos de brilho nos olhos dão vida imediata ao personagem.', 'Ilustração'),
            flip('Contorno Externo Limpo', 'Duplicar a silhueta e soldar cria uma borda externa perfeita estilo adesivo.', 'Técnica'),
            flip('Conta-gotas na Referência', 'Captura as cores exatas da imagem original do personagem.', 'Cores'),
            flip('Revisão no Aramado', 'Sempre cheque o projeto em Exibir > Aramado para garantir formas fechadas.', 'Qualidade'),
            flip('Formas Base (Blocagem)', 'Construa cabeça, orelhas e corpo do Ursinho com elipses antes de refinar.', 'Método'),
            flip('Aparar e Soldar no Personagem', 'Una partes do contorno e recorte encaixes limpos sem linhas sobrepostas.', 'Booleana'),
            flip('Expressão Facial', 'Pequenos brilhos brancos nos olhos e alinhamento simétrico dão vida ao mascote.', 'Ilustração'),
            flip('Contorno Variável', 'Ajuste espessuras diferentes para silhueta externa e detalhes internos.', 'Acabamento'),
            flip('Fechamento do Mascote', 'Agrupe (Ctrl+G) e teste em fundos claros e escuros antes de entregar.', 'Entrega'),
        ],
        'quiz' => quizPack('Quiz 24 · Projeto Prático Completo: Vetorizando o Ursinho + Ilustração', [
            q_mcq('Qual detalhe simples dá vida e brilho imediato aos olhos de um personagem vetorial?', ['Deixar sem preenchimento', 'Pequenos círculos brancos de reflexo', 'Aplicar PowerTRACE', 'Usar CMYK 400%'], 1),
            q_input('Qual ferramenta o Prof. Elias usa para capturar as cores exatas da referência do Ursinho?', 'Conta-gotas'),
            q_match('Associe:', [['Soldar silhueta', 'Borda externa uniforme'], ['Aramado', 'Conferir caminhos fechados'], ['Conta-gotas', 'Capturar cores da referência']]),
            q_mcq('Qual conceito corresponde a: "Duplicar a silhueta e soldar cria uma borda externa perfeita estilo adesivo."?', ['Projeto Ursinho', 'Contorno Externo Limpo', 'Conta-gotas na Referência', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Captura as cores exatas da imagem original do personagem."?', ['Conta-gotas na Referência', 'Olhos e Expressão', 'Contorno Externo Limpo', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 24 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 06 · Avaliação dos Módulos 21 a 24', [
            q_mcq('Qual ferramenta automática do CorelDRAW converte um bitmap em curvas vetoriais?', ['PowerClip', 'PowerTRACE (Rastrear Bitmap)', 'Impressão Mesclada', 'Block Shadow'], 1),
            q_input('Qual tipo de preenchimento costuma gerar mais faixas e excesso de nós no PowerTRACE?', 'Degrade'),
            q_match('Associe:', [['PowerTRACE', 'Rastreio automático'], ['Logotipo Detalhado', 'Predefinição para marcas'], ['Remover Fundo', 'Exclui branco no rastreio']]),
            q_mcq('O que devemos fazer com a imagem de referência antes de redesenhar um logo por cima?', ['Aplicar Extrusão', 'Bloquear o objeto', 'Exportar em JPG', 'Converter em texto'], 1),
            q_input('Qual modo de visualização mostra apenas as linhas vetoriais sem preenchimentos?', 'Aramado'),
            q_match('Associe:', [['Bloquear', 'Fixa a referência no fundo'], ['Aramado', 'Mostra apenas linhas vetoriais'], ['Espelhar + Soldar', 'Acelera logos simétricos']]),
            q_mcq('Qual é a melhor ordem de trabalho em uma ilustração vetorial completa?', ['Pintar antes de desenhar', 'Blocagem -> Traçado -> Pintura -> Luz/Sombra', 'Exportar antes de vetorizar', 'Usar apenas 1 camada'], 1),
            q_input('Qual efeito ajuda a criar transições suaves de volume na pintura vetorial?', 'Gradiente'),
            q_match('Associe:', [['Blocagem', 'Formas iniciais da silhueta'], ['Luz e Sombra', 'Volume e profundidade'], ['Ctrl + G', 'Agrupar partes do desenho']]),
            q_mcq('Qual detalhe simples dá vida e brilho imediato aos olhos de um personagem vetorial?', ['Deixar sem preenchimento', 'Pequenos círculos brancos de reflexo', 'Aplicar PowerTRACE', 'Usar CMYK 400%'], 1),
            q_input('Qual ferramenta o Prof. Elias usa para capturar as cores exatas da referência do Ursinho?', 'Conta-gotas'),
            q_match('Associe:', [['Soldar silhueta', 'Borda externa uniforme'], ['Aramado', 'Conferir caminhos fechados'], ['Conta-gotas', 'Capturar cores da referência']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 25,
        'titulo' => '25 · [Avancado] Corel PHOTO-PAINT e Tratamento de Fotos na Suíte Corel',
        'desc' => 'Trate fotos dentro do CorelDRAW e domine o Corel PHOTO-PAINT: efeitos, preto e branco, ajuste e troca de cor.',
        'resumo' => 'Missão 25 — Corel PHOTO-PAINT e Tratamento de Fotos na Suíte Corel

Trate fotos dentro do CorelDRAW e domine o Corel PHOTO-PAINT: efeitos, preto e branco, ajuste e troca de cor.

Dica de Designer & CorelDRAW:
Clique em \'Editar Bitmap\' com uma foto selecionada no CorelDRAW para abri-la direto no Corel PHOTO-PAINT e salvar de volta!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Curso Completo de Corel Photo-Paint do Zero (Grátis) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/69PkKPi9UAU', 'Curso Completo de Corel Photo-Paint do Zero (Grátis) (40 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como tratar fotos no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/L1SyCkxBr-k', 'Como tratar uma imagem no Corel Draw? Como ajustar os níveis de uma foto no corel? Como tratar uma foto no corel? (16 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Tratar Fotos no PHOTO-PAINT (Curso Completo Grátis) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Fa2FVUzNVKM', 'Como Tratar Fotos no PHOTO-PAINT (Curso Completo Grátis) (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Aplicar Efeitos em Fotos no PHOTO-PAINT (Curso Completo Grátis) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/sSpsUKOczHc', 'Como Aplicar Efeitos em Fotos no PHOTO-PAINT (Curso Completo Grátis) (7 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como deixar foto em Preto e Branco no PHOTO-PAINT (Fácil) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Id6iPV-l0eY', 'Como deixar foto em Preto e Branco no PHOTO-PAINT (Fácil) (11 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Substituir Cor no PHOTO-PAINT (Curso Completo Grátis) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/lzkL2WVI5HI', 'Como Substituir Cor no PHOTO-PAINT (Curso Completo Grátis) (11 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Corel PHOTO-PAINT', 'Editor profissional de imagens raster/fotos integrado à suíte CorelDRAW.', 'Suíte Corel'),
            flip('Editar Bitmap', 'Botão na Barra de Propriedades do CorelDRAW que envia a foto direto para o PHOTO-PAINT.', 'Integração'),
            flip('Laboratório de Ajuste', 'Ferramenta rápida para corrigir brilho, contraste, saturação e temperatura de cor.', 'Tratamento'),
            flip('Substituir Cor', 'Permite trocar a cor de roupas, produtos ou fundos mantendo sombras e texturas.', 'Edição'),
            flip('.CPT', 'Formato nativo editável do Corel PHOTO-PAINT que preserva camadas e máscaras.', 'Formato'),
            flip('Curvas e Níveis', 'Ajustes tonais essenciais para corrigir contraste, sombras e altas-luzes.', 'Tratamento'),
            flip('Ferramenta Clone', 'Remove imperfeições e objetos indesejados copiando texturas vizinhas.', 'Retoque'),
            flip('Integração Sem Perda', 'Ao salvar no PHOTO-PAINT, a imagem atualiza automaticamente no .CDR.', 'Fluxo'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
            flip('Ctrl + S (Salvar)', 'Salve seu projeto em .CDR frequentemente para preservar camadas e histórico.', 'Atalho'),
        ],
        'quiz' => quizPack('Quiz 25 · Corel PHOTO-PAINT e Tratamento de Fotos na Suíte Corel', [
            q_mcq('Qual aplicativo da suíte Corel é especializado em edição e tratamento de fotos?', ['Corel Font Manager', 'Corel PHOTO-PAINT', 'Corel CAPTURE', 'Corel CONNECT'], 1),
            q_input('Qual botão no CorelDRAW envia uma foto selecionada diretamente para edição no PHOTO-PAINT?', 'Editar Bitmap'),
            q_match('Associe:', [['PHOTO-PAINT', 'Edição avançada de fotos'], ['.CPT', 'Arquivo editável com camadas'], ['Laboratório de Ajuste', 'Brilho, contraste e cor']]),
            q_mcq('Qual conceito corresponde a: "Ferramenta rápida para corrigir brilho, contraste, saturação e temperatura de cor."?', ['Corel PHOTO-PAINT', 'Laboratório de Ajuste', 'Substituir Cor', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Permite trocar a cor de roupas, produtos ou fundos mantendo sombras e texturas."?', ['Substituir Cor', 'Editar Bitmap', 'Laboratório de Ajuste', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 25 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 26,
        'titulo' => '26 · [Avancado] Inteligência Artificial no CorelDRAW 2026 e CorelDRAW Web/Go',
        'desc' => 'Explore Text-to-Vector, geração de imagens com IA, vetorização de esboços, CorelDRAW Go e CorelDRAW Web.',
        'resumo' => 'Missão 26 — Inteligência Artificial no CorelDRAW 2026 e CorelDRAW Web/Go

Explore Text-to-Vector, geração de imagens com IA, vetorização de esboços, CorelDRAW Go e CorelDRAW Web.

Dica de Designer & CorelDRAW:
Mesmo ao gerar vetores com IA (Text-to-Vector), sempre revise e limpe os nós na Ferramenta Forma antes de enviar para corte ou gráfica!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Testei as novas ferramentas de IA do novo CorelDRAW Graphics Suite 2026 — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/9Iu7SKB_HI0', 'Testei as novas ferramentas de IA do novo CorelDRAW Graphics Suite 2026 (15 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar a nova IA do CorelDRAW Graphics Suite 2026 para criar Imagens! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/4pdw8KIkTE4', 'Como usar a nova IA do CorelDRAW Graphics Suite 2026 para criar Imagens! (8 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · O Jeito Mais Fácil de Vetorizar um Logo Hoje no CorelDRAW! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/3Vymv5g5R40', 'O Jeito Mais Fácil de Vetorizar um Logo Hoje no CorelDRAW! (3 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Transformar um Esboço em um Desenho Vetorial Profissional! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/GHCmmBmCpds', 'Como Transformar um Esboço em um Desenho Vetorial Profissional! (3 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Transformar um Esboço em um Desenho Vetorial Profissional! (Parte 2 · 2 min) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/hHcE6LbHR1Q', 'Como Transformar um Esboço em um Desenho Vetorial Profissional! (2 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Conheça o CorelDRAW Go – Como usar Passo a Passo! (Fácil) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/LSDXF3B6FyE', 'Conheça o CorelDRAW Go – Como usar Passo a Passo! (Fácil) (24 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · CorelDRAW Web Funciona? Criando um Logo do Zero no Navegador! — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/nA0CH_emfOM', 'CorelDRAW Web Funciona? Criando um Logo do Zero no Navegador! (17 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Text-to-Vector (IA 2026)', 'Gera ilustrações e ícones vetoriais editáveis a partir de descrições em texto.', 'IA CorelDRAW'),
            flip('Revisão de Nós pós-IA', 'Conferir e simplificar nós após geração por IA garante arquivos leves e limpos.', 'Qualidade'),
            flip('CorelDRAW Web', 'Versão executada diretamente no navegador para criações e edições rápidas na nuvem.', 'Nuvem'),
            flip('CorelDRAW Go', 'Ferramenta simplificada e intuitiva da Corel para designs rápidos.', 'Ecossistema'),
            flip('Imagem para Vetor com IA', 'Aprimora esboços desenhados à mão antes de convertê-los em curvas limpas.', 'Fluxo'),
            flip('CorelDRAW Web / Go', 'Versão em nuvem no navegador para revisões rápidas e edições em qualquer lugar.', 'Plataforma'),
            flip('Upscaling com IA', 'Ampliação inteligente de bitmaps com redução de ruído e nitidez de bordas.', 'IA'),
            flip('Rastreio Assistido por IA', 'Melhora a separação de bordas e redução de artefatos JPEG antes do vetor.', 'IA'),
            flip('Estilos Artísticos', 'Filtros neurais para transformar fotos em esboços, aquarela ou ilustração.', 'IA'),
            flip('Fluxo Híbrido Nuvem', 'Compartilhe links de revisão com clientes diretamente da suíte Corel.', 'Colaboração'),
        ],
        'quiz' => quizPack('Quiz 26 · Inteligência Artificial no CorelDRAW 2026 e CorelDRAW Web/Go', [
            q_mcq('O que devemos sempre fazer após gerar um ícone ou logo com IA no CorelDRAW?', ['Exportar sem olhar', 'Revisar e limpar os nós vetoriais', 'Converter em GIF', 'Aumentar para 1000 DPI'], 1),
            q_input('Qual versão do CorelDRAW roda diretamente no navegador web?', 'CorelDRAW Web'),
            q_match('Associe:', [['Text-to-Vector', 'Gera vetor a partir de texto'], ['CorelDRAW Web', 'Edição no navegador'], ['Revisão de Nós', 'Limpeza pós-IA']]),
            q_mcq('Qual conceito corresponde a: "Versão executada diretamente no navegador para criações e edições rápidas na nuvem."?', ['Text-to-Vector (IA 2026)', 'CorelDRAW Web', 'CorelDRAW Go', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Ferramenta simplificada e intuitiva da Corel para designs rápidos."?', ['CorelDRAW Go', 'Revisão de Nós pós-IA', 'CorelDRAW Web', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 26 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 27,
        'titulo' => '27 · [Avancado] Fundamentos de Logotipos, Grid Geométrico e Identidade Visual',
        'desc' => 'Aprenda teoria de logotipos (isotipo, isologo, imagotipo), briefing, grid geométrico e Manual de Marca.',
        'resumo' => 'Missão 27 — Fundamentos de Logotipos, Grid Geométrico e Identidade Visual

Aprenda teoria de logotipos (isotipo, isologo, imagotipo), briefing, grid geométrico e Manual de Marca.

Dica de Designer & CorelDRAW:
Um bom logotipo funciona primeiro em 1 cor (preto e branco) e em tamanho reduzido (como ícone de perfil) antes de receber efeitos!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · O que é um logotipo, como criar um bom logotipo — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/egsqaWwYacY', 'Aula em Português do Brasil (25 min) sobre Fundamentos de Logotipos, Grid Geométrico e Identidade Visual. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Tipos de logotipo - isotipo, isologo, imagotipo — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/lw4FW0z0yuM', 'Quais são os tipos de logotipo? Como classificar os logotipos? (15 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · O Segredo pra criar bons logotipos — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/dJgcZRzKuIw', 'Como criar um bom logotipo? (29 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um logo com grid no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/dE14Gh2zVuM', 'Como fazer um logotipo com grid no corel? Como usar grid no Corel Draw? (13 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como Criar uma Marca e Logotipo do Zero | Identidade Visual, Briefing e Branding — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/mZsIjxu0hAU', 'Como Criar uma Marca e Logotipo do Zero | Identidade Visual, Briefing e Branding (66 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um manual de Identidade Visual  - Manual de marca ou logotipo — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/PAi1hmVAgP8', 'Aula em Português do Brasil (31 min) sobre Fundamentos de Logotipos, Grid Geométrico e Identidade Visual. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Briefing', 'Questionário inicial com o cliente para entender público, valores, concorrentes e posicionamento.', 'Branding'),
            flip('Isotipo vs Logotipo', 'Isotipo é apenas o símbolo; Logotipo é o nome/tipografia; Imagotipo combina os dois.', 'Classificação'),
            flip('Grid Geométrico', 'Malha construtiva de círculos e retângulos que traz proporção e equilíbrio ao símbolo.', 'Construção'),
            flip('Manual de Identidade Visual', 'Documento que define regras de uso da marca: versões, área de respiro, cores e tipografia.', 'Entrega'),
            flip('Teste em 1 Cor', 'Validar se o logo continua legível em preto sólido sem degradês ou sombras.', 'Regra de Ouro'),
            flip('Área de Proteção (Respiro)', 'Espaço mínimo livre ao redor da marca baseado em um módulo do próprio logo.', 'Manual da Marca'),
            flip('Redução Mínima', 'Tamanho menor em mm/px em que o logotipo ainda permanece legível.', 'Identidade'),
            flip('Versões da Marca', 'Principal, horizontal, vertical, monocromática e negativa.', 'Manual da Marca'),
            flip('Briefing e Conceito', 'Todo logotipo nasce de pesquisa de público, valores e diferenciação.', 'Design'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 27 · Fundamentos de Logotipos, Grid Geométrico e Identidade Visual', [
            q_mcq('Qual documento reúne as regras de aplicação, cores, tipografia e área de proteção de uma marca?', ['Cartão de Visitas', 'Manual de Identidade Visual', 'Flyer', 'PowerTRACE'], 1),
            q_input('Como se chama a etapa inicial de coleta de informações e objetivos junto ao cliente?', 'Briefing'),
            q_match('Associe:', [['Isotipo', 'Apenas o símbolo gráfico'], ['Grid Geométrico', 'Proporção e harmonia do logo'], ['Manual de Marca', 'Regras de uso e cores']]),
            q_mcq('Qual conceito corresponde a: "Malha construtiva de círculos e retângulos que traz proporção e equilíbrio ao símbolo."?', ['Briefing', 'Grid Geométrico', 'Manual de Identidade Visual', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Documento que define regras de uso da marca: versões, área de respiro, cores e tipografia."?', ['Manual de Identidade Visual', 'Isotipo vs Logotipo', 'Grid Geométrico', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 27 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 28,
        'titulo' => '28 · [Avancado] Criação de Logotipos na Prática (Projetos Guiados)',
        'desc' => 'Acompanhe 8 projetos completos de criação de logotipos no CorelDRAW passo a passo, do esboço à apresentação.',
        'resumo' => 'Missão 28 — Criação de Logotipos na Prática (Projetos Guiados)

Acompanhe 8 projetos completos de criação de logotipos no CorelDRAW passo a passo, do esboço à apresentação.

Dica de Designer & CorelDRAW:
Entregue sempre ao cliente um pacote organizado: .CDR (em curvas), .PDF vetorial, .SVG e .PNG com fundo transparente.

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como fazer um logotipo no Corel Draw (FÁCIL) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/oc0O_saHIlk', 'Como criar um bom logotipo no Corel? (52 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um logotipo no Corel Draw - (passo a passo) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/erbokUs7fqE', 'Como criar um bom logotipo no Corel? Como criar um logo de pizzaria? (50 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um logotipo no Corel Draw (AULA COMPLETA) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/PljyYlTQptg', 'Como criar um bom logotipo no Corel? Como criar um logo pra maquiagem? (41 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um logotipo no Corel draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ELXRIvLTKto', 'Como criar um bom logotipo no Corel? Como criar um logo pra delivery para Vegan Food? (45 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um logotipo no Corel draw (Passo a passo) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/1UJPMZQL9-g', 'Como criar um bom logotipo no Corel? Como criar um logo pra arquitetura? (43 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um logo para canal do Youtube (Logotipo no CorelDRAW) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/2jhhXrfE0ec', 'Neste vídeo te ensino a criar um logo para seu canal do Youtube. (32 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Criando logo simples de joalheria no Coreldraw - Speed Art — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/EKRScigHYhs', 'Aula em Português do Brasil (10 min) sobre Criação de Logotipos na Prática (Projetos Guiados). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Criando logo simples no CorelDraw - SpeedArt — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/PSQawJLRgCY', 'Aula em Português do Brasil (8 min) sobre Criação de Logotipos na Prática (Projetos Guiados). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Versões do Logotipo', 'Horizontal, vertical, reduzida e monocromática (positiva/negativa).', 'Entrega'),
            flip('Área de Respiro', 'Margem mínima vazia ao redor do logo para que nenhum elemento invada a marca.', 'Manual'),
            flip('Tipografia da Marca', 'Escolha de fontes principais e de apoio que reflitam a personalidade do negócio.', 'Design'),
            flip('Pacote de Entrega', 'CDR em curvas + PDF vetorial + SVG + PNG transparente em alta resolução.', 'Profissionalismo'),
            flip('Redução Mínima', 'Tamanho mínimo em mm/px em que o logotipo ainda permanece legível.', 'Regras'),
            flip('Monograma e Símbolo', 'Combinação de iniciais tipográficas com ícone memorável e simples.', 'Logotipo'),
            flip('Espaço Negativo', 'Uso inteligente do fundo vazio para formar uma segunda leitura visual.', 'Criatividade'),
            flip('Alinhamento Óptico', 'Ajuste visual fino além da matemática para formas triangulares ou curvas.', 'Design'),
            flip('Apresentação em Mockup', 'Aplique o logo em fachadas, cartões e embalagens para encantar o cliente.', 'Portfólio'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 28 · Criação de Logotipos na Prática (Projetos Guiados)', [
            q_mcq('Quais versões essenciais um logotipo profissional deve possuir na entrega final?', ['Apenas 1 JPG colorido', 'Horizontal, vertical/reduzida e monocromática', 'Somente arquivo .DOC', 'Apenas versão 3D'], 1),
            q_input('Qual formato vetorial leve é ideal para entregar o logotipo para uso em sites e sistemas web?', 'SVG'),
            q_match('Associe:', [['Área de Respiro', 'Margem livre ao redor do logo'], ['SVG', 'Vetor para web'], ['PNG Transparente', 'Aplicação sobre fotos']]),
            q_mcq('Qual conceito corresponde a: "Escolha de fontes principais e de apoio que reflitam a personalidade do negócio."?', ['Versões do Logotipo', 'Tipografia da Marca', 'Pacote de Entrega', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "CDR em curvas + PDF vetorial + SVG + PNG transparente em alta resolução."?', ['Pacote de Entrega', 'Área de Respiro', 'Tipografia da Marca', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 28 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 07 · Avaliação dos Módulos 25 a 28', [
            q_mcq('Qual aplicativo da suíte Corel é especializado em edição e tratamento de fotos?', ['Corel Font Manager', 'Corel PHOTO-PAINT', 'Corel CAPTURE', 'Corel CONNECT'], 1),
            q_input('Qual botão no CorelDRAW envia uma foto selecionada diretamente para edição no PHOTO-PAINT?', 'Editar Bitmap'),
            q_match('Associe:', [['PHOTO-PAINT', 'Edição avançada de fotos'], ['.CPT', 'Arquivo editável com camadas'], ['Laboratório de Ajuste', 'Brilho, contraste e cor']]),
            q_mcq('O que devemos sempre fazer após gerar um ícone ou logo com IA no CorelDRAW?', ['Exportar sem olhar', 'Revisar e limpar os nós vetoriais', 'Converter em GIF', 'Aumentar para 1000 DPI'], 1),
            q_input('Qual versão do CorelDRAW roda diretamente no navegador web?', 'CorelDRAW Web'),
            q_match('Associe:', [['Text-to-Vector', 'Gera vetor a partir de texto'], ['CorelDRAW Web', 'Edição no navegador'], ['Revisão de Nós', 'Limpeza pós-IA']]),
            q_mcq('Qual documento reúne as regras de aplicação, cores, tipografia e área de proteção de uma marca?', ['Cartão de Visitas', 'Manual de Identidade Visual', 'Flyer', 'PowerTRACE'], 1),
            q_input('Como se chama a etapa inicial de coleta de informações e objetivos junto ao cliente?', 'Briefing'),
            q_match('Associe:', [['Isotipo', 'Apenas o símbolo gráfico'], ['Grid Geométrico', 'Proporção e harmonia do logo'], ['Manual de Marca', 'Regras de uso e cores']]),
            q_mcq('Quais versões essenciais um logotipo profissional deve possuir na entrega final?', ['Apenas 1 JPG colorido', 'Horizontal, vertical/reduzida e monocromática', 'Somente arquivo .DOC', 'Apenas versão 3D'], 1),
            q_input('Qual formato vetorial leve é ideal para entregar o logotipo para uso em sites e sistemas web?', 'SVG'),
            q_match('Associe:', [['Área de Respiro', 'Margem livre ao redor do logo'], ['SVG', 'Vetor para web'], ['PNG Transparente', 'Aplicação sobre fotos']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 29,
        'titulo' => '29 · [Avancado] Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas',
        'desc' => 'Crie posts e stories para Instagram, thumbnails para YouTube, camisetas esportivas, mockups, canecas e padrões de estampa.',
        'resumo' => 'Missão 29 — Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas

Crie posts e stories para Instagram, thumbnails para YouTube, camisetas esportivas, mockups, canecas e padrões de estampa.

Dica de Designer & CorelDRAW:
Para redes sociais trabalhe em RGB e pixels (1080x1350 feed, 1080x1920 stories); para sublimação de canecas espelhe a arte antes de imprimir!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Criar Posts Profissionais para Instagram — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ZkcNXjDrxlw', 'Aula em Português do Brasil (38 min) sobre Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar Post para Instagram no Corel Draw Fácil (AULA GRÁTIS) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/839ESKizJ4U', 'Como criar Post para Instagram no Corel Draw Fácil (AULA GRÁTIS) (26 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar Post para Instagram no Corel Draw Fácil (AULA GRÁTIS) (Parte 2 · 24 min) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/knab7eS8GxY', 'Como criar Post para Instagram no Corel Draw Fácil (AULA GRÁTIS) (24 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer thumbnail - capa para youtube - no Corel de um modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Xsb8LfbmAEs', 'Aula em Português do Brasil (25 min) sobre Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · (TUTORIAL) Como fazer uma camiseta no CorelDraw  - Camisa do Barcelona — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/ysIxSJnEPtc', 'Aula em Português do Brasil (26 min) sobre Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer mudar as cores de uma camiseta no Corel estilo Mockup de camiseta personalizado? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/kQFgcVupePw', 'Aula em Português do Brasil (15 min) sobre Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Imperdível: Como Criar Canecas Personalizadas com Corel (Curso Grátis) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/FWHSCP7dpvQ', 'Imperdível: Como Criar Canecas Personalizadas com Corel (Curso Grátis) (38 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar estampas com padrão de imagem no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/pUuE9eJzSyw', 'Aula em Português do Brasil (15 min) sobre Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar padrão de estampa com vetor no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/YKUuGHzST1g', 'Aula em Português do Brasil (11 min) sobre Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('1080 x 1350 px', 'Formato retrato padrão de alta retenção para posts do feed no Instagram.', 'Redes Sociais'),
            flip('1080 x 1920 px', 'Dimensão vertical 9:16 para Stories e Reels.', 'Redes Sociais'),
            flip('1280 x 720 px', 'Dimensão padrão 16:9 para Thumbnails do YouTube.', 'YouTube'),
            flip('Sublimação de Caneca', 'Gabarito padrão ~21x9,5 cm, sempre impresso ESPELHADO para transferência térmica.', 'Estamparia'),
            flip('Padrão de Estampa (Raport)', 'Preenchimento de padrão vetorial ou bitmap que se repete sem emendas visíveis.', 'Estamparia'),
            flip('1080 x 1080 / 1080 x 1350', 'Dimensões padrão de feed quadrado e retrato (4:5) para Instagram.', 'Redes Sociais'),
            flip('1280 x 720 (Thumbnail)', 'Proporção 16:9 com tipografia gigante e alto contraste para YouTube.', 'Redes Sociais'),
            flip('Zona Segura de Stories', 'Evite textos nos 250 px superiores e inferiores (1080 x 1920).', 'Layout'),
            flip('Sublimação (Canecas/Camisetas)', 'Exige modo de cor adequado, espelhamento no papel transfer e alta nitidez.', 'Estamparia'),
            flip('Separação de Cores (Silk)', 'Serigrafia usa chapados sólidos ou retículas sem degradês complexos.', 'Estamparia'),
        ],
        'quiz' => quizPack('Quiz 29 · Redes Sociais, Thumbnails, Estampas, Camisetas e Canecas', [
            q_mcq('Qual a dimensão vertical padrão (9:16) em pixels para Stories e Reels do Instagram?', ['800 x 600', '1080 x 1920', '1280 x 720', '500 x 500'], 1),
            q_input('O que é obrigatório fazer com a arte antes de imprimir no papel sublimático para canecas/camisetas?', 'Espelhar'),
            q_match('Associe:', [['1080x1350 px', 'Post Feed Retrato Instagram'], ['1280x720 px', 'Thumbnail YouTube'], ['Raport', 'Estampa contínua repetida']]),
            q_mcq('Qual conceito corresponde a: "Dimensão padrão 16:9 para Thumbnails do YouTube."?', ['1080 x 1350 px', '1280 x 720 px', 'Sublimação de Caneca', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Gabarito padrão ~21x9,5 cm, sempre impresso ESPELHADO para transferência térmica."?', ['Sublimação de Caneca', '1080 x 1920 px', '1280 x 720 px', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 29 e ganhou +10 XP.'),
        'prova' => null,
    ],
    [
        'ordem' => 30,
        'titulo' => '30 · [Avancado] Produção Gráfica: Cartões de Visita, Cotas Técnicas e Impressos',
        'desc' => 'Monte cartões de visita simples, duplos e mini, domine Dimensão Paralela, Conectores e preparo para plotter de recorte.',
        'resumo' => 'Missão 30 — Produção Gráfica: Cartões de Visita, Cotas Técnicas e Impressos

Monte cartões de visita simples, duplos e mini, domine Dimensão Paralela, Conectores e preparo para plotter de recorte.

Dica de Designer & CorelDRAW:
Cartão de visita padrão brasileiro mede 90x50 mm (ou 88x48 mm); adicione 2–3 mm de sangria de cada lado e 4–5 mm de margem de segurança interna!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como Fazer um Cartão de Visitas no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/CcaPbN7exCk', 'Aula em Português do Brasil (30 min) sobre Produção Gráfica: Cartões de Visita, Cotas Técnicas e Impressos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um Cartão de Visitas no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/axP9I23OBrE', 'Como fazer um cartão de visitas? Como criar um cartão de visitas no Corel Draw? Bem-vindo ao nosso curso gratuito de Corel Draw! (25 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como montar um cartão de visitas duplo no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/d-slu_yzsFE', 'Como fazercartão de visitas duplo no corel? Como fazer uma arte para cartão de visitas duplo no corel draw? (18 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um mini cartão de visitas no Corel — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/CnvLqQiUiCk', 'Como fazer um mini cartão no corel? Como fazer uma arte para mini cartão de visitas no corel draw? (10 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um cartão de visitas no Corel Draw [Fácil] — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/iT6TkwzRAvs', 'Criar um bom cartão de visitas é a tarefa básica de todo designer gráfico. (22 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar a ferramenta Dimensão Paralela no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/7XxWEEoAb8Y', 'Como usar a ferramenta Dimensão Paralela no Corel Draw? Pra que serve a ferramenta dimensão paralela no corel? (17 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como alterar valores da dimensão paralela no Corel — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/y3AQsGAuwQU', 'Como alterar valores da dimensão paralela no Corel Draw? (4 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar ferramenta Conector no Coreldraw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/bCTZALNaJIg', 'Aula em Português do Brasil (12 min) sobre Produção Gráfica: Cartões de Visita, Cotas Técnicas e Impressos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como desenhar uma flor para recorte no Corel de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Ml864OGgleI', 'Aula em Português do Brasil (17 min) sobre Produção Gráfica: Cartões de Visita, Cotas Técnicas e Impressos. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Cartão 90 x 50 mm', 'Medida padrão de cartão de visitas no Brasil (com sangria: 94x54 mm ou 96x56 mm).', 'Gráfica'),
            flip('Margem de Segurança', 'Recuo interno de 4 a 5 mm para que textos e logos não sejam cortados na guilhotina.', 'Pré-Impressão'),
            flip('Dimensão Paralela', 'Ferramenta de cotagem técnica que exibe medidas reais em plantas e embalagens.', 'Técnico'),
            flip('Plotter de Recorte', 'Exige vetor fechado limpo, sem preenchimentos sobrepostos ou nós duplicados.', 'Produção'),
            flip('Cartão Duplo', 'Layout de 4 faces com vinco central exigindo atenção à leitura após dobrado.', 'Gráfica'),
            flip('Cartão de Visita (90 x 50 mm)', 'Formato padrão brasileiro com sangria de 3 mm (96 x 56 mm total).', 'Gráfica'),
            flip('Margem de Segurança (5 mm)', 'Mantenha textos e logos longe da linha de corte para não serem refilados.', 'Pré-Impressão'),
            flip('Ferramenta Dimensão Paralela', 'Insere cotas técnicas reais em projetos de móveis, fachadas e embalagens.', 'Técnico'),
            flip('Verniz Localizado', 'Máscara em 100% Preto (K) em página separada indicando área de brilho.', 'Acabamento'),
            flip('Faca Especial (Corte)', 'Linha em cor Spot dedicada com espessura mínima indicando dobra ou corte.', 'Acabamento'),
        ],
        'quiz' => quizPack('Quiz 30 · Produção Gráfica: Cartões de Visita, Cotas Técnicas e Impressos', [
            q_mcq('Qual é a medida padrão (sem sangria) de um cartão de visitas tradicional no Brasil?', ['50 x 30 mm', '90 x 50 mm', '210 x 297 mm', '100 x 150 mm'], 1),
            q_input('Qual ferramenta do CorelDRAW cria cotas e medidas técnicas em projetos?', 'Dimensao Paralela'),
            q_match('Associe:', [['Margem de Segurança', 'Protege textos do corte'], ['Plotter de Recorte', 'Vetor limpo sem sobreposição'], ['Cartão Duplo', '4 faces com vinco']]),
            q_mcq('Qual conceito corresponde a: "Ferramenta de cotagem técnica que exibe medidas reais em plantas e embalagens."?', ['Cartão 90 x 50 mm', 'Dimensão Paralela', 'Plotter de Recorte', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Exige vetor fechado limpo, sem preenchimentos sobrepostos ou nós duplicados."?', ['Plotter de Recorte', 'Margem de Segurança', 'Dimensão Paralela', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 30 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 08 · Avaliação dos Módulos 27 a 30', [
            q_mcq('Qual documento reúne as regras de aplicação, cores, tipografia e área de proteção de uma marca?', ['Cartão de Visitas', 'Manual de Identidade Visual', 'Flyer', 'PowerTRACE'], 1),
            q_input('Como se chama a etapa inicial de coleta de informações e objetivos junto ao cliente?', 'Briefing'),
            q_match('Associe:', [['Isotipo', 'Apenas o símbolo gráfico'], ['Grid Geométrico', 'Proporção e harmonia do logo'], ['Manual de Marca', 'Regras de uso e cores']]),
            q_mcq('Quais versões essenciais um logotipo profissional deve possuir na entrega final?', ['Apenas 1 JPG colorido', 'Horizontal, vertical/reduzida e monocromática', 'Somente arquivo .DOC', 'Apenas versão 3D'], 1),
            q_input('Qual formato vetorial leve é ideal para entregar o logotipo para uso em sites e sistemas web?', 'SVG'),
            q_match('Associe:', [['Área de Respiro', 'Margem livre ao redor do logo'], ['SVG', 'Vetor para web'], ['PNG Transparente', 'Aplicação sobre fotos']]),
            q_mcq('Qual a dimensão vertical padrão (9:16) em pixels para Stories e Reels do Instagram?', ['800 x 600', '1080 x 1920', '1280 x 720', '500 x 500'], 1),
            q_input('O que é obrigatório fazer com a arte antes de imprimir no papel sublimático para canecas/camisetas?', 'Espelhar'),
            q_match('Associe:', [['1080x1350 px', 'Post Feed Retrato Instagram'], ['1280x720 px', 'Thumbnail YouTube'], ['Raport', 'Estampa contínua repetida']]),
            q_mcq('Qual é a medida padrão (sem sangria) de um cartão de visitas tradicional no Brasil?', ['50 x 30 mm', '90 x 50 mm', '210 x 297 mm', '100 x 150 mm'], 1),
            q_input('Qual ferramenta do CorelDRAW cria cotas e medidas técnicas em projetos?', 'Dimensao Paralela'),
            q_match('Associe:', [['Margem de Segurança', 'Protege textos do corte'], ['Plotter de Recorte', 'Vetor limpo sem sobreposição'], ['Cartão Duplo', '4 faces com vinco']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 31,
        'titulo' => '31 · [Avancado] Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais',
        'desc' => 'Gere centenas de números sequenciais, certificados, etiquetas, 100 posts com IA e diagrame jornais e livros.',
        'resumo' => 'Missão 31 — Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais

Gere centenas de números sequenciais, certificados, etiquetas, 100 posts com IA e diagrame jornais e livros.

Dica de Designer & CorelDRAW:
Com Impressão Mesclada + arquivo CSV/TXT você gera 500 certificados ou 1.000 rifas numeradas em menos de 2 minutos!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como usar a impressão mesclada no corel - Criar números sequenciais automaticamente — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/bZ1i6T8f-nQ', 'Como usar a impressão mesclada no CorelDraw?Como fazer números sequenciais no Corel? (11 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Usar a impressão mesclada no corel - Números sequênciais automaticamente para notas, talões e rifas — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/92GVLa9KzSI', 'Aula em Português do Brasil (9 min) sobre Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como usar a impressão mesclada no Corel pra colocar nomes em certificados automaticamente — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/-GCdqCeD658', 'Aula em Português do Brasil (13 min) sobre Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como imprimir várias etiquetas numeradas em sequência em uma mesma página do Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/QGnisk072IQ', 'Como usar a impressão mesclada no CorelDraw?Como fazer números sequenciais no Corel? (10 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · CorelDRAW: Como fazer 100 artes personalizadas em menos de 10 minutos! (impressão mesclada) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Yhdyn7LA0rk', 'CorelDRAW: Como Criar 100 Designs Personalizados em Menos de 10 Minutos! (Impressão Mesclada) (13 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Crie 100 POSTAGENS para INSTAGRAM em Minutos com Corel Draw e ChatGPT — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/XYLni79Z7v0', 'Crie 100 POSTAGENS para INSTAGRAM em Minutos com Corel Draw e ChatGPT! (18 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como criar um Jornal estilo Classificados no Corel Draw e ganhar dinheiro de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/Ij5b9T7_nu8', 'Aula em Português do Brasil (55 min) sobre Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um livro de desenhos para colorir no Corel Draw e ganhar dinheiro — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/9DVEREDtzRk', 'Aula em Português do Brasil (27 min) sobre Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um livro de história infantil no Corel e ganhar dinheiro — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/tDEM9jkQgYE', 'Aula em Português do Brasil (32 min) sobre Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('Impressão Mesclada (Print Merge)', 'Arquivo > Impressão mesclada: preenche campos dinâmicos a partir de sequências ou planilhas CSV.', 'Automação'),
            flip('Números Sequenciais', 'Geração automática de numeração para rifas, ingressos, talões e crachás.', 'Aplicação'),
            flip('Mesclar para Novo Documento', 'Cria um .CDR multipágina com todos os registros prontos para conferência ou PDF.', 'Fluxo'),
            flip('Imposição em Folha Única', 'Combinar Impressão Mesclada com layout de impressão para caber várias etiquetas numa A4.', 'Produtividade'),
            flip('Diagramação Multipágina', 'Uso de páginas mestras, numeração automática e colunas para livros e jornais.', 'Editorial'),
            flip('Impressão Mesclada (Data Merge)', 'Conecta planilhas CSV/TXT ao CorelDRAW para gerar centenas de crachás/convites.', 'Automação'),
            flip('Campos Dinâmicos', 'Marcadores como <Nome> e <Codigo> substituídos automaticamente por linha.', 'Automação'),
            flip('Numeração Sequencial', 'Gera rifas, ingressos e etiquetas numeradas sem digitação manual.', 'Produtividade'),
            flip('Páginas Mestras', 'Elementos fixos (cabeçalho, rodapé, numeração) replicados em catálogos.', 'Editorial'),
            flip('Estilos de Objeto e Texto', 'Atualize títulos ou caixas em todo o livro alterando um único estilo.', 'Editorial'),
        ],
        'quiz' => quizPack('Quiz 31 · Dados Variáveis (Impressão Mesclada), Automação e Projetos Editoriais', [
            q_mcq('Qual recurso do CorelDRAW preenche nomes de certificados ou números de rifas automaticamente?', ['PowerTRACE', 'Impressão Mesclada (Print Merge)', 'Mídia Artística', 'Envelope'], 1),
            q_input('Qual formato de tabela simples pode ser importado na Impressão Mesclada com lista de nomes?', 'CSV'),
            q_match('Associe:', [['Impressão Mesclada', 'Dados variáveis automáticos'], ['Mesclar para Novo Doc', 'Gera páginas conferíveis'], ['Página Mestra', 'Repetição em livros/jornais']]),
            q_mcq('Qual conceito corresponde a: "Cria um .CDR multipágina com todos os registros prontos para conferência ou PDF."?', ['Impressão Mesclada (Print Merge)', 'Mesclar para Novo Documento', 'Imposição em Folha Única', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Combinar Impressão Mesclada com layout de impressão para caber várias etiquetas numa A4."?', ['Imposição em Folha Única', 'Números Sequenciais', 'Mesclar para Novo Documento', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 31 e ganhou +10 XP.'),
        'prova' => provaPack('Prova 09 · Avaliação dos Módulos 28 a 31', [
            q_mcq('Quais versões essenciais um logotipo profissional deve possuir na entrega final?', ['Apenas 1 JPG colorido', 'Horizontal, vertical/reduzida e monocromática', 'Somente arquivo .DOC', 'Apenas versão 3D'], 1),
            q_input('Qual formato vetorial leve é ideal para entregar o logotipo para uso em sites e sistemas web?', 'SVG'),
            q_match('Associe:', [['Área de Respiro', 'Margem livre ao redor do logo'], ['SVG', 'Vetor para web'], ['PNG Transparente', 'Aplicação sobre fotos']]),
            q_mcq('Qual a dimensão vertical padrão (9:16) em pixels para Stories e Reels do Instagram?', ['800 x 600', '1080 x 1920', '1280 x 720', '500 x 500'], 1),
            q_input('O que é obrigatório fazer com a arte antes de imprimir no papel sublimático para canecas/camisetas?', 'Espelhar'),
            q_match('Associe:', [['1080x1350 px', 'Post Feed Retrato Instagram'], ['1280x720 px', 'Thumbnail YouTube'], ['Raport', 'Estampa contínua repetida']]),
            q_mcq('Qual é a medida padrão (sem sangria) de um cartão de visitas tradicional no Brasil?', ['50 x 30 mm', '90 x 50 mm', '210 x 297 mm', '100 x 150 mm'], 1),
            q_input('Qual ferramenta do CorelDRAW cria cotas e medidas técnicas em projetos?', 'Dimensao Paralela'),
            q_match('Associe:', [['Margem de Segurança', 'Protege textos do corte'], ['Plotter de Recorte', 'Vetor limpo sem sobreposição'], ['Cartão Duplo', '4 faces com vinco']]),
            q_mcq('Qual recurso do CorelDRAW preenche nomes de certificados ou números de rifas automaticamente?', ['PowerTRACE', 'Impressão Mesclada (Print Merge)', 'Mídia Artística', 'Envelope'], 1),
            q_input('Qual formato de tabela simples pode ser importado na Impressão Mesclada com lista de nomes?', 'CSV'),
            q_match('Associe:', [['Impressão Mesclada', 'Dados variáveis automáticos'], ['Mesclar para Novo Doc', 'Gera páginas conferíveis'], ['Página Mestra', 'Repetição em livros/jornais']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
    [
        'ordem' => 32,
        'titulo' => '32 · [Avancado] Fechamento de Arquivo, Pré-Impressão, Portfólio e Mercado',
        'desc' => 'Feche PDF/X-1a para gráfica (sangria, marcas de corte, ink limit 240%, verniz localizado), exporte em lote e monte seu portfólio.',
        'resumo' => 'Missão 32 — Fechamento de Arquivo, Pré-Impressão, Portfólio e Mercado

Feche PDF/X-1a para gráfica (sangria, marcas de corte, ink limit 240%, verniz localizado), exporte em lote e monte seu portfólio.

Dica de Designer & CorelDRAW:
Checklist final antes da gráfica: 1) CMYK; 2) 300 DPI; 3) Textos em curvas (Ctrl+Q); 4) Sangria + Marcas de corte; 5) PDF/X-1a!

Créditos das vídeo-aulas de apoio em PT-BR: canal Coisas de Designer (David Nell).',
        'videos' => [
            vid('Vídeo PT-BR · Como fechar um arquivo para a gráfica- passo a passo - Designer Gráfico — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/J7JgwUJGYas', 'Aula em Português do Brasil (12 min) sobre Fechamento de Arquivo, Pré-Impressão, Portfólio e Mercado. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como resolver ink limit 240% ao enviar arquivos para gráfica - Design Gráfico — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/4B4FVf8H0Kw', 'Aula em Português do Brasil (10 min) sobre Fechamento de Arquivo, Pré-Impressão, Portfólio e Mercado. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer cartão com verniz localizado no Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/jB8ASmck1As', 'Como fazer um cartão com verniz localizado no corel? Como fazer uma arte com aplicação de verniz UV? (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como exportar vários arquivos de uma vez no CorelDraw - JPG, PNG e PDF — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/NWLqRzMADfQ', 'Como exportar vários arquivos em JPG no corel draw? (13 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como fazer um poster impresso em partes no Corel DRAW — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/xkgpMcxVZU8', 'Como fazer um poster no corel? Como impreimir um desenho grande em vários pedaços no Corel Draw? (13 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · CALMA! Aprenda a resolver arte serrilhada no CorelDraw (Dica Especial) — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/G5ESLTykTRQ', 'CALMA! Aprenda a resolver arte serrilhada no CorelDraw (Dica Especial) (8 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Importância do Portfolio para Designer - Onde fazer? — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/6IrDVDxPWSE', 'Aula em Português do Brasil (11 min) sobre Fechamento de Arquivo, Pré-Impressão, Portfólio e Mercado. Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como ganhar dinheiro com o Corel Draw — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/d4o2QZnLo4Q', 'Como ganhar dinheiro com o Corel Draw? Como ganhar dinheiro trabalhando com o Corel? (36 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Como ganhar dinheiro com seus desenhos feitos no Corel Draw de modo fácil — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/RKuiSQwjalo', 'Como ganhar dinheiro com seus desenhos feitos no Corel Draw de modo fácil (14 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
            vid('Vídeo PT-BR · Porque eu ainda uso o Corel Draw em 2026 — Créditos: Coisas de Designer (David Nell)', 'https://www.youtube.com/embed/qtml3m9qpB4', 'Por que eu uso o CorelDRAW e não o Illustrator? (CorelDRAW 2026) (36 min, PT-BR). Créditos do vídeo: canal Coisas de Designer (David Nell).'),
        ],
        'cards' => [
            flip('PDF/X-1a', 'Padrão gráfico mais aceito pelas gráficas brasileiras: CMYK seguro, fontes incorporadas/curvas.', 'Pré-Impressão'),
            flip('Sangria (Bleed)', 'Excesso de 3 a 5 mm além do corte final para evitar filetes brancos após a guilhotina.', 'Pré-Impressão'),
            flip('Ink Limit 240%–300%', 'Limite máximo de soma das tintas CMYK para não manchar nem atrasar secagem no papel.', 'Gráfica'),
            flip('Verniz Localizado', 'Máscara separada em 100% K (Preto puro) indicando exatamente onde aplicar brilho UV.', 'Acabamento'),
            flip('Portfólio Profissional', 'Seleção comentada dos melhores projetos (Behance/Instagram/site) para conquistar clientes.', 'Carreira'),
            flip('Checklist de Pré-Impressão', 'Fontes em curvas, imagens CMYK 300 DPI, sangria 3 mm e sem efeitos RGB.', 'Pré-Impressão'),
            flip('Sobreimpressão (Overprint)', 'Evite texto branco em overprint (ele desaparece na impressão!).', 'Diagnóstico'),
            flip('Portfólio Estratégico', 'Mostre processo, antes/depois, aplicação em mockups e resultado.', 'Carreira'),
            flip('Precificação de Design', 'Calcule horas, complexidade, direitos de uso e valor percebido pelo cliente.', 'Mercado'),
            flip('Vetor vs. Bitmap', 'Vetor usa curvas matemáticas (nítido em qualquer tamanho); Bitmap usa grade de pixels.', 'Conceito'),
        ],
        'quiz' => quizPack('Quiz 32 · Fechamento de Arquivo, Pré-Impressão, Portfólio e Mercado', [
            q_mcq('Qual padrão de PDF é o mais exigido por gráficas para garantir cores CMYK e pré-impressão segura?', ['PDF Web', 'PDF/X-1a', 'PNG-24', 'DOCX'], 1),
            q_input('Qual é o excesso de arte além da linha de corte chamado na gráfica (geralmente 3 a 5 mm)?', 'Sangria'),
            q_match('Associe:', [['Sangria', 'Evita borda branca no corte'], ['Ink Limit', 'Soma máxima das tintas CMYK'], ['Verniz Localizado', 'Máscara 100% K para brilho UV']]),
            q_mcq('Qual conceito corresponde a: "Limite máximo de soma das tintas CMYK para não manchar nem atrasar secagem no papel."?', ['PDF/X-1a', 'Ink Limit 240%–300%', 'Verniz Localizado', 'Nenhum'], 1),
            q_mcq('Qual recurso define: "Máscara separada em 100% K (Preto puro) indicando exatamente onde aplicar brilho UV."?', ['Verniz Localizado', 'Sangria (Bleed)', 'Ink Limit 240%–300%', 'Outros'], 0),
        ], 'Excelente! Você concluiu o Quiz do Módulo 32 e ganhou +10 XP.'),
        'prova' => provaPack('Prova Final · Certificação CorelDRAW (Módulo 32)', [
            q_mcq('Qual a dimensão vertical padrão (9:16) em pixels para Stories e Reels do Instagram?', ['800 x 600', '1080 x 1920', '1280 x 720', '500 x 500'], 1),
            q_input('O que é obrigatório fazer com a arte antes de imprimir no papel sublimático para canecas/camisetas?', 'Espelhar'),
            q_match('Associe:', [['1080x1350 px', 'Post Feed Retrato Instagram'], ['1280x720 px', 'Thumbnail YouTube'], ['Raport', 'Estampa contínua repetida']]),
            q_mcq('Qual é a medida padrão (sem sangria) de um cartão de visitas tradicional no Brasil?', ['50 x 30 mm', '90 x 50 mm', '210 x 297 mm', '100 x 150 mm'], 1),
            q_input('Qual ferramenta do CorelDRAW cria cotas e medidas técnicas em projetos?', 'Dimensao Paralela'),
            q_match('Associe:', [['Margem de Segurança', 'Protege textos do corte'], ['Plotter de Recorte', 'Vetor limpo sem sobreposição'], ['Cartão Duplo', '4 faces com vinco']]),
            q_mcq('Qual recurso do CorelDRAW preenche nomes de certificados ou números de rifas automaticamente?', ['PowerTRACE', 'Impressão Mesclada (Print Merge)', 'Mídia Artística', 'Envelope'], 1),
            q_input('Qual formato de tabela simples pode ser importado na Impressão Mesclada com lista de nomes?', 'CSV'),
            q_match('Associe:', [['Impressão Mesclada', 'Dados variáveis automáticos'], ['Mesclar para Novo Doc', 'Gera páginas conferíveis'], ['Página Mestra', 'Repetição em livros/jornais']]),
            q_mcq('Qual padrão de PDF é o mais exigido por gráficas para garantir cores CMYK e pré-impressão segura?', ['PDF Web', 'PDF/X-1a', 'PNG-24', 'DOCX'], 1),
            q_input('Qual é o excesso de arte além da linha de corte chamado na gráfica (geralmente 3 a 5 mm)?', 'Sangria'),
            q_match('Associe:', [['Sangria', 'Evita borda branca no corte'], ['Ink Limit', 'Soma máxima das tintas CMYK'], ['Verniz Localizado', 'Máscara 100% K para brilho UV']]),
        ], 'Avaliação objetiva com anti-cola ativo. Leia com atenção antes de enviar.', 'Parabéns! Você foi aprovado na avaliação!'),
    ],
];

// Remover eventuais módulos antigos fora da faixa 1..32
DB::table('aulas')->where('curso_id', $cursoId)->where('ordem', '>', 32)->delete();

$totalAulas = 0;
$totalConteudos = 0;

foreach ($modulesData as $m) {
    $aulaId = upsertAula($cursoId, $m['ordem'], $m['titulo'], $m['desc']);
    $totalAulas++;
    $keptTitles = [];
    $ord = 1;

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
    upsertConteudo($aulaId, $tPdf, 'pdf', null, $pdfPath, 'Apostila em PDF em Português do Brasil alinhada ao módulo.', $ord++, 1);

    $writtenPdfPath = sprintf('cursos/coreldraw/aula-escrita-%02d.pdf', $m['ordem']);
    $tWrittenPdf = 'Aula Escrita Ilustrada · ' . preg_replace('/^\d+\s*·\s*\[[^\]]+\]\s*/', '', $m['titulo']);
    $keptTitles[] = $tWrittenPdf;
    upsertConteudo($aulaId, $tWrittenPdf, 'pdf', null, $writtenPdfPath, 'Aula escrita completa e ilustrada com diagramas, passo a passo e glossário do módulo.', $ord++, 1);

    $audioPath = sprintf('cursos/coreldraw/audio-%02d.mp3', $m['ordem']);
    $tAudio = sprintf('Áudio Aula %02d · Resumo em Podcast (MP3)', $m['ordem']);
    $keptTitles[] = $tAudio;
    upsertConteudo($aulaId, $tAudio, 'arquivo', null, $audioPath, 'Áudio-aula estilo podcast/audiobook resumindo os principais conceitos e atalhos deste módulo.', $ord++, 1);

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

    $tRef = ($m['ordem'] === 19) ? 'Ferramenta Web · remove.bg (Remover Fundo)' : 'Referencia oficial';
    $refUrl = ($m['ordem'] === 19) ? 'https://www.remove.bg/' : $REF_COREL;
    $refDesc = ($m['ordem'] === 19)
        ? 'Site recomendado pelo Prof. Elias para remoção rápida de fundo com IA (remove.bg).'
        : 'Site oficial do CorelDRAW em Português.';
    $keptTitles[] = $tRef;
    upsertConteudo($aulaId, $tRef, 'link', $refUrl, null, $refDesc, $ord++, 0);

    if (!empty($m['extra_links'])) {
        foreach ($m['extra_links'] as $el) {
            if ($el['titulo'] !== $tRef) {
                $keptTitles[] = $el['titulo'];
                upsertConteudo($aulaId, $el['titulo'], 'link', $el['url'], null, $el['desc'], $ord++, 0);
            }
        }
    }

    $keptTitles[] = $m['quiz']['titulo'];
    upsertConteudo($aulaId, $m['quiz']['titulo'], 'quiz', json_encode($m['quiz'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Quiz interativo de fixação.', $ord++, 0);

    if (!empty($m['prova'])) {
        $keptTitles[] = $m['prova']['titulo'];
        upsertConteudo($aulaId, $m['prova']['titulo'], 'prova', json_encode($m['prova'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null, 'Prova objetiva do módulo (anti-fraude ativo).', $ord++, 0);
    }

    // Remove conteúdos antigos (como vídeos em inglês removidos) que não pertencem mais ao módulo
    DB::table('conteudos')
        ->where('aula_id', $aulaId)
        ->whereNotIn('titulo', $keptTitles)
        ->delete();

    $totalConteudos += DB::table('conteudos')->where('aula_id', $aulaId)->count();
}

echo json_encode([
    'curso_id' => $cursoId,
    'titulo' => $courseTitle,
    'aulas' => $totalAulas,
    'conteudos' => $totalConteudos,
    'xp_maximo' => $totalConteudos * 10,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . PHP_EOL;
