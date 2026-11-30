<main class="home-page">
<div class="banner">
    <img class="banner-image" src="assets/images/home/banner_image.png" alt="<?= paleo_text('Imagem Banner'); ?>">

    <div class="banner-info">
        <div class="banner-logo">
            <div class="img-div">
                <img src="assets/images/logo.png" alt="<?= paleo_text('Logo'); ?>">
            </div>
            <div class="text-div">
                <h1>PALEOPEDIA</h1>
                <h3><?= paleo_text('TRANSFORMANDO CONHECIMENTO CIENTÍFICO EM UMA JORNADA PELO PASSADO'); ?></h3>
            </div>
        </div>
        <p><?= paleo_text('Explore milhões de anos de história de forma simples, organizada e envolvente, e descubra como a vida evoluiu em nosso planeta ao longo de diferentes eras e transformações naturais. Conheça espécies extintas, os ambientes em que viveram, fósseis raros preservados ao longo do tempo, curiosidades científicas fascinantes e os períodos geológicos que marcaram profundamente a formação, a biodiversidade e a história da Terra.'); ?></p>
    </div>
</div>

<div class="info-body">
    <img class="separatio_img" src="assets/images/home/separation_image.png" alt="<?= paleo_text('Imagem para separeção'); ?>">

    <div class="info_1">
        <div class="left">
            <span class="info-number"><?= paleo_text('01 — INTRODUÇÃO'); ?></span>
            <h3><?= paleo_text('O QUE É PALEONTOLOGIA?'); ?></h3>
            <p><?= paleo_text('A paleontologia é a ciência que estuda a vida que existiu na Terra há milhões de anos. Através da análise de fósseis, ossos, pegadas e vestígios preservados nas rochas, os cientistas conseguem compreender como viviam os organismos do passado e como o planeta mudou ao longo do tempo. Além dos dinossauros, essa área também investiga plantas, animais marinhos e diversos outros seres que fizeram parte da história da vida na Terra.'); ?></p>
        </div>
        <div class="right">
            <img src="assets/images/home/info1_image.jpg" alt="">
        </div>
    </div>

    <div class="info_2">
        <div class="up">
            <span class="info-number"><?= paleo_text('02 — REGISTROS FÓSSEIS'); ?></span>
            <h3><?= paleo_text('ESTUDO DOS FÓSSEIS'); ?></h3>
            <p><?= paleo_text('Os fósseis são registros naturais preservados ao longo de milhões de anos e representam uma das principais fontes de informação sobre a vida pré-histórica. Através deles, os cientistas conseguem identificar espécies extintas, compreender antigos ecossistemas e estudar processos evolutivos que marcaram profundamente a história do planeta. Esses vestígios ajudam a revelar hábitos, características físicas e até possíveis comportamentos de organismos que viveram em diferentes períodos geológicos.'); ?></p>
        </div>
        <div class="down">
            <img src="assets/images/home/info2_image1.jpg" alt="">
            <img src="assets/images/home/info2_image2.jpg" alt="">
            <img src="assets/images/home/info2_image3.jpg" alt="">
        </div>
    </div>

    <div class="info_3">
        <div class="left">
             <img src="assets/images/home/info3_image.jpg" alt="">
        </div>
        <div class="right">
            <span class="info-number"><?= paleo_text('03 — DESCOBERTAS'); ?></span>
            <h3><?= paleo_text('COMO CIENTISTAS DESCOBREM ESPÉCIES?'); ?></h3>
            <p><?= paleo_text('A descoberta de novas espécies envolve anos de pesquisa, escavações e análises detalhadas realizadas por paleontólogos. Os fósseis encontrados passam por processos de limpeza, preservação e estudo em laboratório, onde cada detalhe é cuidadosamente analisado. Os cientistas comparam estruturas ósseas, tamanhos, formatos e características específicas com espécies já conhecidas para identificar possíveis diferenças.'); ?>
            <br><br>
            <?= paleo_text('Além das análises tradicionais, tecnologias modernas como modelagem 3D, tomografias e reconstruções digitais auxiliam na criação de representações mais precisas dos organismos do passado. Esse trabalho permite não apenas descobrir novas espécies, mas também compreender relações evolutivas, mudanças ambientais e adaptações que ocorreram ao longo da história da Terra.'); ?></p>
        </div>
    </div>

    <div class="info_1">
        <div class="left">
            <span class="info-number"><?= paleo_text('04 — IMPORTÂNCIA CIENTÍFICA'); ?></span>
            <h3><?= paleo_text('IMPORTÂNCIA PARA A TERRA'); ?></h3>
            <p><?= paleo_text('O estudo da paleontologia ajuda a compreender as transformações ambientais, climáticas e biológicas que ocorreram ao longo da história da Terra. Através da análise de fósseis e registros geológicos, os cientistas conseguem estudar extinções em massa, mudanças climáticas antigas e eventos naturais que influenciaram diretamente a evolução da vida no planeta.'); ?>
            <br>
            <?= paleo_text('Essas informações contribuem para diversas áreas da ciência e auxiliam pesquisadores a entender melhor os processos naturais que moldaram o mundo ao longo de milhões de anos.'); ?></p>
        </div>
        <div class="right">
            <img src="assets/images/home/info4_image.jpg" alt="">
        </div>
    </div>

    <img class="separatio_img" src="assets/images/home/separation_image2.png" alt="<?= paleo_text('Imagem para separeção'); ?>">
</div>

<?php include('includes/spotlight_banner.php') ?>

<section class="Links">
    <a class="link-card link-period" href="index.php?page=period">
        <div class="link-content">
            <h2><?= paleo_text('PERÍODOS'); ?></h2>
            <p><?= paleo_text('Explore as eras geológicas e descubra como a Terra se transformou ao longo do tempo.'); ?></p>
        </div>
    </a>

    <a class="link-card link-species" href="index.php?page=species">
        <div class="link-content">
            <h2><?= paleo_text('ESPÉCIES'); ?></h2>
            <p><?= paleo_text('Conheça os organismos que habitaram nosso planeta e suas fascinantes histórias.'); ?></p>
        </div>
    </a>
</section>
</main>
