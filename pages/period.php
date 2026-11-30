
<?php

include(__DIR__ . '/../config/database.php');

function buildGeologicalScaleRows($node, $childrenByParent, $path = [])
{
    $path[] = $node;

    $children = $childrenByParent[$node['id']] ?? [];

    if (empty($children)) {
        return [$path];
    }

    $rows = [];

    foreach ($children as $child) {
        $rows = array_merge(
            $rows,
            buildGeologicalScaleRows($child, $childrenByParent, $path)
        );
    }

    return $rows;
}

$scaleStmt = $conn->query("
    SELECT id, name, slug, type, parent_id
    FROM geo_time
    ORDER BY begin_year DESC, name ASC
");

$scaleDivisions = $scaleStmt->fetchAll(PDO::FETCH_ASSOC);

$childrenByParent = [];
$scaleRoots = [];

foreach ($scaleDivisions as $division) {
    if ($division['parent_id'] === null) {
        $scaleRoots[] = $division;
    } else {
        $childrenByParent[$division['parent_id']][] = $division;
    }
}

$scaleRows = [];

foreach ($scaleRoots as $root) {
    $scaleRows = array_merge(
        $scaleRows,
        buildGeologicalScaleRows($root, $childrenByParent)
    );
}

$scaleTableRows = [];
$scaleGroupedAges = [];

foreach ($scaleRows as $path) {
    $lastDivision = $path[count($path) - 1];

    if ($lastDivision['type'] === 'idade' && count($path) > 1) {
        $parentPath = array_slice($path, 0, -1);
        $parentDivision = $parentPath[count($parentPath) - 1];
        $groupKey = 'parent-' . $parentDivision['id'];

        if (!isset($scaleGroupedAges[$groupKey])) {
            $scaleGroupedAges[$groupKey] = count($scaleTableRows);
            $scaleTableRows[] = [
                'path' => $parentPath,
                'ages' => []
            ];
        }

        $scaleTableRows[$scaleGroupedAges[$groupKey]]['ages'][] = $lastDivision;
    } else {
        $scaleTableRows[] = [
            'path' => $path,
            'ages' => []
        ];
    }
}

$scaleColumns = [
    'eon' => 'Éon',
    'era' => 'Era',
    'periodo' => 'Período',
    'epoca' => 'Época',
    'idade' => 'Idade'
];

$scalePages = [
    'eon' => 'time_info',
    'era' => 'time_info',
    'periodo' => 'time_info',
    'epoca' => 'time_info',
    'idade' => 'time_info'
];

?>

<main class="period-page">

    <!-- INTRODUÇÃO E BANNER -->

    <section class="period-intro">
        <div class="period-hero">
            <img class="period-hero-image" src="assets/images/period/period_banner.jpg" alt="<?= paleo_text('Representação da história geológica da Terra'); ?>">
            <div class="period-hero-overlay"></div>
            <div class="period-hero-content">
                <span class="period-hero-label">
                    <?= paleo_text('A HISTÓRIA DO NOSSO PLANETA'); ?>
                </span>

                <h1>
                    <?= paleo_is_english() ? 'GEOLOGICAL' : 'TEMPO'; ?> <span><?= paleo_is_english() ? 'TIME' : 'GEOLÓGICO'; ?></span>
                </h1>
                <a href="#geological-scale" class="period-hero-link">
                    <?= paleo_text('EXPLORAR A ESCALA GEOLÓGICA'); ?>
                    <i class="fa-solid fa-arrow-down"></i>
                </a>
            </div>
        </div>

        <div class="period-introduction">
            <div class="period-introduction-content">
                <div class="period-introduction-text">
                    <span><?= paleo_text('01 — INTRODUÇÃO'); ?></span>
                    <h2><?= paleo_text('O QUE É O TEMPO GEOLÓGICO?'); ?></h2>
                    <p>
                        <?= paleo_text('O tempo geológico representa toda a história da Terra, desde sua formação, há aproximadamente 4,54 bilhões de anos, até os dias atuais. Para compreender essa enorme escala de tempo, os cientistas organizaram a história do planeta em diferentes divisões, permitindo estudar suas transformações geológicas, climáticas e biológicas.'); ?>
                    </p>
                    <p>
                        <?= paleo_text('Cada divisão representa um intervalo marcado por acontecimentos importantes, como mudanças na configuração dos continentes, alterações ambientais, surgimento de grupos de organismos e grandes eventos de extinção.'); ?>
                    </p>
                </div>

                <div class="period-introduction-highlight">
                    <span> <?= paleo_is_english() ? '4.54' : '4,54'; ?> </span>
                    <strong><?= paleo_text('BILHÕES DE ANOS'); ?></strong>
                    <p>
                        <?= paleo_text('Idade aproximada da Terra, estimada por meio de evidências geológicas e datações radiométricas.'); ?>
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ORGANIZAÇÃO DO TEMPO GEOLÓGICO -->

    <section class="period-hierarchy">
        <div class="period-section-heading">
            <span><?= paleo_text('02 — ORGANIZAÇÃO'); ?></span>
            <h2><?= paleo_text('COMO O TEMPO GEOLÓGICO É DIVIDIDO?'); ?></h2>
            <p>
                <?= paleo_text('A escala do tempo geológico é organizada em unidades hierárquicas, que vão dos maiores intervalos de tempo até subdivisões mais específicas.'); ?>
            </p>
        </div>
        <div class="period-hierarchy-table-wrapper">
            <table class="period-hierarchy-table">
                <thead>
                    <tr>
                        <th><?= paleo_text('Divisão'); ?></th>
                        <th><?= paleo_text('Descrição'); ?></th>
                        <th><?= paleo_text('Organização'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <span class="hierarchy-level"><?= paleo_is_english() ? '1st' : '1º'; ?></span>
                            <strong><?= paleo_text('Éon'); ?></strong>
                        </td>
                        <td>
                            <?= paleo_text('Representa os maiores intervalos da história da Terra, abrangendo bilhões de anos e grandes transformações no planeta.'); ?>
                        </td>
                        <td>
                            <?= paleo_text('Subdivide-se em eras.'); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="hierarchy-level"><?= paleo_is_english() ? '2nd' : '2º'; ?></span>
                            <strong><?= paleo_text('Era'); ?></strong>
                        </td>
                        <td>
                            <?= paleo_text('Reúne intervalos marcados por importantes mudanças na vida, na geologia e nas condições ambientais da Terra.'); ?>
                        </td>
                        <td>
                            <?= paleo_text('Subdivide-se em períodos.'); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="hierarchy-level"><?= paleo_is_english() ? '3rd' : '3º'; ?></span>
                            <strong><?= paleo_text('Período'); ?></strong>
                        </td>
                        <td>
                            <?= paleo_text('Divide as eras em intervalos menores, caracterizados por transformações geológicas, climáticas e biológicas.'); ?>
                        </td>
                        <td>
                            <?= paleo_text('Subdivide-se em épocas.'); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="hierarchy-level"><?= paleo_is_english() ? '4th' : '4º'; ?></span>
                            <strong><?= paleo_text('Época'); ?></strong>
                        </td>
                        <td>
                            <?= paleo_text('Representa subdivisões dos períodos, permitindo identificar mudanças ocorridas em intervalos mais específicos.'); ?>
                        </td>
                        <td>
                            <?= paleo_text('Subdivide-se em idades.'); ?>
                        </td>
                    </tr>

                    <tr>
                        <td>
                            <span class="hierarchy-level"><?= paleo_is_english() ? '5th' : '5º'; ?></span>
                            <strong><?= paleo_text('Idade'); ?></strong>
                        </td>
                        <td>
                            <?= paleo_text('Corresponde às menores unidades da escala apresentada, utilizadas para representar intervalos mais detalhados da história geológica.'); ?>
                        </td>
                        <td>
                            <?= paleo_text('É a menor subdivisão dessa hierarquia.'); ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="period-hierarchy-note">
            <i class="fa-solid fa-circle-info"></i>
            <p>
                <?= paleo_text('Essas unidades seguem uma hierarquia: os éons são subdivididos em eras, as eras em períodos, os períodos em épocas e as épocas em idades.'); ?>
            </p>
        </div>
    </section>

    <!-- ESCALA DO TEMPO GEOLOGICO -->

    <section class="period-scale" id="geological-scale">
        <div class="period-section-heading">
            <span><?= paleo_text('03 — ESCALA GEOLÓGICA'); ?></span>
            <h2><?= paleo_text('A ESCALA ESTRATIGRÁFICA DA TERRA'); ?></h2>
            <p>
                <?= paleo_text('Explore a organização do tempo geológico, desde os grandes intervalos da história terrestre até suas subdivisões mais específicas. Selecione uma divisão para conhecer seus detalhes.'); ?>
            </p>
        </div>

        <?php if (!empty($scaleTableRows)) { ?>
            <p class="period-scroll-hint" id="period-scroll-hint"><?= paleo_text('↔ Deslize a tabela para os lados para explorar todas as divisões.'); ?></p>
            <div class="period-scale-table-wrapper" role="region" tabindex="0" aria-label="<?= paleo_text('Tabela da escala geológica'); ?>" aria-describedby="period-scroll-hint">
                <table class="period-scale-table">
                    <thead>
                        <tr>
                            <th scope="col"><?= paleo_text('Éon'); ?></th>
                            <th scope="col"><?= paleo_text('Era'); ?></th>
                            <th scope="col"><?= paleo_text('Período'); ?></th>
                            <th scope="col"><?= paleo_text('Época'); ?></th>
                            <th scope="col"><?= paleo_text('Idade'); ?></th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($scaleTableRows as $rowIndex => $tableRow) { ?>
                            <?php
                                $path = $tableRow['path'];
                                $ages = $tableRow['ages'];
                                $divisionsByType = array_fill_keys(
                                    array_keys($scaleColumns),
                                    null
                                );

                                foreach ($path as $division) {
                                    $divisionsByType[$division['type']] = $division;
                                }
                            ?>
                            <tr>
                                <?php foreach ($scaleColumns as $type => $label) { ?>

                                    <?php if ($type === 'idade' && !empty($ages)) { ?>
                                        <?php
                                            $ageCount = count($ages);
                                            $parentName = $path[count($path) - 1]['name'];
                                        ?>
                                        <td class="period-scale-cell period-scale-cell-idade">
                                            <details class="period-scale-age-dropdown">
                                                <summary aria-label="<?= paleo_text('Mostrar ou ocultar as idades de'); ?> <?= paleo_text($parentName); ?>">
                                                    <span><?= $ageCount; ?> <?= paleo_text($ageCount === 1 ? 'idade' : 'idades'); ?></span>
                                                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                                                </summary>
                                                <div class="period-scale-age-items">
                                                    <?php foreach ($ages as $age) { ?>
                                                        <a
                                                            href="index.php?page=<?= $scalePages['idade']; ?>&slug=<?= urlencode($age['slug']); ?>"
                                                            class="period-scale-link period-scale-age-link"
                                                        >
                                                            <?= paleo_text($age['name']); ?>
                                                        </a>
                                                    <?php } ?>
                                                </div>
                                            </details>
                                        </td>
                                        <?php continue; ?>
                                    <?php } ?>

                                    <?php
                                        $division = $divisionsByType[$type];

                                        if ($division === null) {
                                            echo '<td class="period-scale-empty">—</td>';
                                            continue;
                                        }

                                        $previousDivision = null;

                                        if ($rowIndex > 0) {
                                            foreach ($scaleTableRows[$rowIndex - 1]['path'] as $previous) {
                                                if ($previous['type'] === $type) {
                                                    $previousDivision = $previous;
                                                    break;
                                                }
                                            }
                                        }

                                        if (
                                            $previousDivision !== null &&
                                            $previousDivision['id'] == $division['id']
                                        ) {
                                            continue;
                                        }

                                        $rowspan = 1;

                                        for (
                                            $nextIndex = $rowIndex + 1;
                                            $nextIndex < count($scaleTableRows);
                                            $nextIndex++
                                        ) {
                                            $nextDivision = null;

                                            foreach ($scaleTableRows[$nextIndex]['path'] as $next) {
                                                if ($next['type'] === $type) {
                                                    $nextDivision = $next;
                                                    break;
                                                }
                                            }

                                            if (
                                                $nextDivision !== null &&
                                                $nextDivision['id'] == $division['id']
                                            ) {
                                                $rowspan++;
                                            } else {
                                                break;
                                            }
                                        }

                                        $page = $scalePages[$type];
                                        $slug = urlencode($division['slug']);
                                        $name = paleo_text($division['name']);
                                    ?>

                                    <td
                                        class="period-scale-cell period-scale-cell-<?= $type; ?>"
                                        rowspan="<?= $rowspan; ?>"
                                    >
                                        <a
                                            href="index.php?page=<?= $page; ?>&slug=<?= $slug; ?>"
                                            class="period-scale-link"
                                        >
                                            <?= $name; ?>
                                        </a>
                                    </td>
                                <?php } ?>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <div class="period-scale-legend">
                <i class="fa-solid fa-circle-info"></i>
                <p>
                    <?= paleo_text('Selecione uma das divisões da tabela para explorar sua página individual e consultar informações sobre sua duração, características geológicas e acontecimentos.'); ?>
                </p>
            </div>

        <?php } else { ?>
            <p class="period-empty-message">
                <?= paleo_text('Nenhuma divisão do tempo geológico foi cadastrada até o momento.'); ?>
            </p>
        <?php } ?>
    </section>

    <!-- COMO OS CIENTISTAS DIVIDEM O TEMPO -->

    <section class="period-science">
        <div class="period-science-content">

            <div class="period-section-heading period-section-heading-light">
                <span><?= paleo_text('04 — INVESTIGAÇÃO CIENTÍFICA'); ?></span>
                <h2><?= paleo_text('COMO OS CIENTISTAS DETERMINAM O TEMPO GEOLÓGICO?'); ?></h2>
                <p>
                    <?= paleo_text('A divisão da história da Terra não é feita de maneira aleatória. Ela é estabelecida por meio da análise de evidências preservadas nas rochas e nos fósseis.'); ?>
                </p>
            </div>

            <div class="period-science-grid">
                <article class="period-science-card">
                    <div class="period-science-icon">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <h3><?= paleo_text('Camadas de rochas'); ?></h3>
                    <p>
                        <?= paleo_text('A estratigrafia estuda as camadas de rochas e suas relações. Em muitos casos, as camadas inferiores são mais antigas que as superiores, ajudando a estabelecer a sequência dos acontecimentos.'); ?>
                    </p>
                </article>

                <article class="period-science-card">
                    <div class="period-science-icon">
                        <i class="fa-solid fa-bone"></i>
                    </div>
                    <h3><?= paleo_text('Fósseis'); ?></h3>
                    <p>
                        <?= paleo_text('Os fósseis permitem identificar organismos que viveram em diferentes épocas. Algumas espécies são especialmente importantes para reconhecer e comparar camadas geológicas.'); ?>
                    </p>
                </article>

                <article class="period-science-card">
                    <div class="period-science-icon">
                        <i class="fa-solid fa-atom"></i>
                    </div>
                    <h3><?= paleo_text('Datação radiométrica'); ?></h3>
                    <p>
                        <?= paleo_text('A análise do decaimento de elementos radioativos em minerais permite estimar a idade de determinadas rochas e estabelecer datas para acontecimentos geológicos.'); ?>
                    </p>
                </article>

                <article class="period-science-card">
                    <div class="period-science-icon">
                        <i class="fa-solid fa-earth-americas"></i>
                    </div>
                    <h3><?= paleo_text('Mudanças ambientais'); ?></h3>
                    <p>
                        <?= paleo_text('Alterações climáticas, variações no nível dos mares, mudanças na vegetação e grandes eventos geológicos também ajudam a reconhecer transformações importantes na história do planeta.'); ?>
                    </p>
                </article>
            </div>
        </div>
    </section>

    <!-- GRANDES ACONTECIMENTOS -->

    <section class="period-events">
        <div class="period-section-heading">
            <span><?= paleo_text('05 — GRANDES TRANSFORMAÇÕES'); ?></span>
            <h2><?= paleo_text('ACONTECIMENTOS QUE MARCARAM A TERRA'); ?></h2>
            <p>
                <?= paleo_text('Ao longo de bilhões de anos, diversos acontecimentos transformaram profundamente o planeta e a evolução da vida.'); ?>
            </p>
        </div>

        <div class="period-events-grid">
            <article class="period-event-card">
                <div class="period-event-image">
                    <img src="assets/images/period/pangea.jpg" alt="<?= paleo_text('Representação do supercontinente Pangeia'); ?>" loading="lazy">
                    <span><?= paleo_text('CONTINENTES'); ?></span>
                </div>
                <div class="period-event-content">
                    <span><?= paleo_text('ERA PALEOZOICA E MESOZOICA'); ?></span>
                    <h3><?= paleo_text('A formação e fragmentação da Pangeia'); ?></h3>
                    <p>
                        <?= paleo_text('Os continentes já estiveram unidos em um enorme supercontinente chamado Pangeia. Ao longo de milhões de anos, ele se fragmentou, contribuindo para a configuração dos continentes atuais.'); ?>
                    </p>
                </div>
            </article>

            <article class="period-event-card">
                <div class="period-event-image">
                    <img src="assets/images/period/dinosaurs.jpg" alt="<?= paleo_text('Representação de dinossauros'); ?>" loading="lazy">
                    <span><?= paleo_text('BIODIVERSIDADE'); ?></span>
                </div>
                <div class="period-event-content">
                    <span><?= paleo_text('ERA MESOZOICA'); ?></span>
                    <h3><?= paleo_text('A diversificação dos dinossauros'); ?></h3>
                    <p>
                        <?= paleo_text('Durante a Era Mesozoica, os dinossauros se diversificaram e ocuparam diferentes ambientes, tornando-se um dos grupos mais marcantes da história da vida terrestre.'); ?>
                    </p>
                </div>
            </article>

            <article class="period-event-card">
                <div class="period-event-image">
                    <img src="assets/images/period/extinction.jpg" alt="<?= paleo_text('Representação da extinção do Cretáceo-Paleógeno'); ?>" loading="lazy">
                    <span><?= paleo_text('EXTINÇÕES'); ?></span>
                </div>
                <div class="period-event-content">
                    <span><?= paleo_text('FINAL DO CRETÁCEO'); ?></span>
                    <h3><?= paleo_text('A extinção em massa do Cretáceo'); ?></h3>
                    <p>
                        <?= paleo_text('Há aproximadamente 66 milhões de anos, um grande evento de extinção eliminou os dinossauros não avianos e diversos outros grupos de organismos, provocando profundas mudanças nos ecossistemas.'); ?>
                    </p>
                </div>
            </article>

            <article class="period-event-card">
                <div class="period-event-image">
                    <img src="assets/images/period/ice_age.jpg" alt="<?= paleo_text('Representação de uma paisagem da Era do Gelo'); ?>" loading="lazy">
                    <span><?= paleo_text('CLIMA'); ?></span>
                </div>
                <div class="period-event-content">
                    <span><?= paleo_text('PERÍODO QUATERNÁRIO'); ?></span>
                    <h3><?= paleo_text('As grandes glaciações'); ?></h3>
                    <p>
                        <?= paleo_text('Durante o Quaternário, o planeta passou por importantes ciclos de avanço e recuo das geleiras, influenciando o clima, os ambientes e a distribuição de diversas espécies.'); ?>
                    </p>
                </div>
            </article>
        </div>
    </section>
</main>