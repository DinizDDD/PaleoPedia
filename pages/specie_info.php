<?php

if (!isset($page, $slug) || $page !== 'species_info' || !is_string($slug) || $slug === '') {
    http_response_code(404);
    exit('Página não encontrada. Acesse pelo index.php.');
}

require_once __DIR__ . '/../config/database.php';

$stmt = $conn->prepare("
    SELECT
        species.*,
        geo_time.name AS period_name,
        geo_time.type AS period_type,

        principal_file._path AS image_path,
        principal_file.legenda AS image_legend,

        COALESCE(
            behavior_file._path,
            principal_file._path
        ) AS behavior_image_path,

        COALESCE(
            ecology_file._path,
            principal_file._path
        ) AS ecology_image_path,

        COALESCE(
            curiosities_file._path,
            principal_file._path
        ) AS curiosities_image_path,

        COALESCE(
            discovery_file._path,
            principal_file._path
        ) AS discovery_image_path

    FROM species

    LEFT JOIN geo_time
        ON species.geotime_id = geo_time.id

    LEFT JOIN species_images AS principal_relation
        ON principal_relation.species_id = species.id
        AND principal_relation.purpose = 'principal'

    LEFT JOIN images AS principal_file
        ON principal_file.id = COALESCE(
            principal_relation.image_id,
            species.image_id
        )

    LEFT JOIN species_images AS behavior_relation
        ON behavior_relation.species_id = species.id
        AND behavior_relation.purpose = 'behavior'

    LEFT JOIN images AS behavior_file
        ON behavior_file.id = behavior_relation.image_id

    LEFT JOIN species_images AS ecology_relation
        ON ecology_relation.species_id = species.id
        AND ecology_relation.purpose = 'ecology'

    LEFT JOIN images AS ecology_file
        ON ecology_file.id = ecology_relation.image_id

    LEFT JOIN species_images AS curiosities_relation
        ON curiosities_relation.species_id = species.id
        AND curiosities_relation.purpose = 'curiosities'

    LEFT JOIN images AS curiosities_file
        ON curiosities_file.id = curiosities_relation.image_id

    LEFT JOIN species_images AS discovery_relation
        ON discovery_relation.species_id = species.id
        AND discovery_relation.purpose = 'discovery'

    LEFT JOIN images AS discovery_file
        ON discovery_file.id = discovery_relation.image_id

    WHERE species.slug = :slug
    LIMIT 1
");

$stmt->execute([':slug' => $slug]);
$species = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$species) {
    if (!headers_sent()) {
        http_response_code(404);
    }
    echo '<main class="species-page"><h1>' . paleo_text('Espécie não encontrada') . '</h1>';
    echo '<p><a href="index.php?page=species">' . paleo_text('Voltar à lista de espécies') . '</a></p></main>';
    return;
}

function formatValue($value)
{
    if ($value === null || $value === '') {
        return paleo_text('Não informado');
    }

    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatNumber($value, $unit = '', $decimals = 2)
{
    if ($value === null || $value === '') {
        return paleo_text('Não informado');
    }

    $number = number_format((float) $value, $decimals, paleo_is_english() ? '.' : ',', paleo_is_english() ? ',' : '.');
    $number = rtrim(rtrim($number, '0'), paleo_is_english() ? '.' : ',');

    return $number . ($unit !== '' ? ' ' . $unit : '');
}

function formatWeight($value): string
{
    if ($value === null || $value === '' || !is_numeric($value) || (float) $value < 0) {
        return paleo_text('Não informado');
    }

    $kg = (float) $value;

    if ($kg < 1) {
        return formatNumber($kg * 1000, 'g');
    }

    if ($kg >= 1000) {
        return formatNumber($kg / 1000, 't', 6);
    }

    return formatNumber($kg, 'kg', 3);
}

function getDietName($diet)
{
    $diets = [
        'carnívoro' => 'Carnívoro',
        'herbívoro' => 'Herbívoro',
        'onívoro' => 'Onívoro',
        'piscívoro' => 'Piscívoro',
        'insetívoro' => 'Insetívoro',
        'filtrador' => 'Filtrador',
        'detritívoro' => 'Detritívoro'
    ];

    return $diets[$diet] ?? $diet;
}

/* HIERARQUIA */

$geologicalTime = [];
$geotimeId = $species['geotime_id'] ?? null;
$visitedGeotimeIds = [];

while ($geotimeId) {
    if (isset($visitedGeotimeIds[$geotimeId])) {
        break;
    }

    $visitedGeotimeIds[$geotimeId] = true;

    $timeStmt = $conn->prepare("
        SELECT id, name, slug, type, parent_id
        FROM geo_time
        WHERE id = :id
        LIMIT 1
    ");

    $timeStmt->execute([':id' => $geotimeId]);
    $time = $timeStmt->fetch(PDO::FETCH_ASSOC);

    if (!$time) {
        break;
    }

    $geologicalTime[] = $time;
    $geotimeId = $time['parent_id'];
}

$geologicalTime = array_reverse($geologicalTime);

$geologicalTimeByType = [];
foreach ($geologicalTime as $time) {
    $geologicalTimeByType[$time['type']] = $time;
}

$geologicalTimeNames = array_column($geologicalTime, 'name');

$geologicalTimeText = implode(' → ', $geologicalTimeNames);

if ($geologicalTimeText === '') {
    $geologicalTimeText = 'Não informado';
}

function speciesGeologicalLink(?array $time, bool $upper = false): string
{
    $label = paleo_display($time['name'] ?? null, $upper);

    if (empty($time['slug']) || empty($time['name'])) {
        return $label;
    }

    $url = 'index.php?page=time_info&slug=' . rawurlencode($time['slug']);

    return '<a class="species-geotime-link" href="' . paleo_escape($url) . '">' . $label . '</a>';
}

/* TAXONOMIA */

$taxonomy = [];

if (!empty($species['taxon_id'])) {
    $taxonId = $species['taxon_id'];
    $visitedTaxonIds = [];

    while ($taxonId) {
        if (isset($visitedTaxonIds[$taxonId])) {
            break;
        }

        $visitedTaxonIds[$taxonId] = true;

        $taxonStmt = $conn->prepare("
            SELECT id, parent_id, name, rank
            FROM tax
            WHERE id = :id
            LIMIT 1
        ");

        $taxonStmt->execute([':id' => $taxonId]);
        $taxon = $taxonStmt->fetch(PDO::FETCH_ASSOC);

        if (!$taxon) {
            break;
        }

        $taxonomy[] = $taxon;
        $taxonId = $taxon['parent_id'];
    }

    $taxonomy = array_reverse($taxonomy);
}

/* ESPECIES RELACIONADAS */

$relationStmt = $conn->prepare("
    SELECT
        related.id,
        related.name,
        related.scientific_name,
        related.slug,
        related.continent,

        COALESCE(
            card_file._path,
            principal_file._path,
            legacy_file._path
        ) AS image_path

    FROM species AS current_species

    INNER JOIN geo_time AS current_geo_time
        ON current_geo_time.id = current_species.geotime_id

    INNER JOIN species AS related
        ON related.id != current_species.id

    INNER JOIN geo_time AS related_time
        ON related_time.id = related.geotime_id

    LEFT JOIN species_images AS card_relation
        ON card_relation.species_id = related.id
        AND card_relation.purpose = 'card'

    LEFT JOIN images AS card_file
        ON card_file.id = card_relation.image_id

    LEFT JOIN species_images AS principal_relation
        ON principal_relation.species_id = related.id
        AND principal_relation.purpose = 'principal'

    LEFT JOIN images AS principal_file
        ON principal_file.id = principal_relation.image_id

    LEFT JOIN images AS legacy_file
        ON legacy_file.id = related.image_id

    WHERE current_species.id = :species_id

        AND current_geo_time.begin_year > related_time.end_year
        AND related_time.begin_year > current_geo_time.end_year

    ORDER BY related.name
");

$relationStmt->execute([
    ':species_id' => $species['id']
]);

$timeRelatedSpecies = $relationStmt->fetchAll(PDO::FETCH_ASSOC);


/* CONTINENTES COMPARAÇÃO */

$currentContinents = preg_split(
    '/\s*[,\/;]\s*|\s+e\s+/u',
    trim($species['continent'] ?? ''),
    -1,
    PREG_SPLIT_NO_EMPTY
);

$currentContinents = array_map(
    fn($continent) => mb_strtolower(trim($continent), 'UTF-8'),
    $currentContinents
);

$relatedSpecies = array_values(array_filter(
    $timeRelatedSpecies,
    function ($related) use ($currentContinents) {

        $relatedContinents = preg_split(
            '/\s*[,\/;]\s*|\s+e\s+/u',
            trim($related['continent'] ?? ''),
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        $relatedContinents = array_map(
            fn($continent) => mb_strtolower(trim($continent), 'UTF-8'),
            $relatedContinents
        );

        return count(
            array_intersect($currentContinents, $relatedContinents)
        ) > 0;
    }
));
?>

<main class="species-page">

    <section class="species-hero">
        <div class="species-hero-banner">
            <?php if (!empty($species['image_path'])) { ?>
                <img
                    src="<?= formatValue($species['image_path']); ?>"
                    alt="<?= paleo_display($species['name']); ?>"
                >
            <?php } ?>
            <div class="species-hero-overlay"></div>
            <div class="species-hero-title">
                <h1>
                    <?= paleo_display($species['name'], true); ?>
                </h1>
            </div>

            <div class="species-hero-info">
                <h2 translate="no">
                    <?= formatValue($species['scientific_name']); ?>
                </h2>
                <h4>
                    <?= paleo_display(getDietName($species['diet']), true); ?>
                    |
                    <?= speciesGeologicalLink($geologicalTimeByType['periodo'] ?? null, true); ?>
                    |
                    <?= paleo_display($species['continent'], true); ?>
                </h4>
                <p>
                    <?= paleo_display($species['summary']); ?>
                </p>
            </div>
        </div>
    </section>

    <!-- CARACTERISTICAS DA ESPECIE -->

    <section class="species-basic-section">
        <div class="species-section-title">
            <span><?= paleo_text('INFORMAÇÕES'); ?></span>
            <h2><?= paleo_text('Características da espécie'); ?></h2>
            <p>
                <?= paleo_text('Conheça as principais características físicas, biológicas e geográficas desta espécie.'); ?>
            </p>
        </div>

        <div class="species-characteristics-grid">

            <div class="species-characteristics-group">

                <div class="species-characteristics-heading">

                    <div>
                        <h3><?= paleo_text('Dimensões físicas'); ?></h3>
                        <p><?= paleo_text('Proporções e tamanho corporal'); ?></p>
                    </div>
                </div>

                <div class="species-characteristics-list">
                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Comprimento'); ?></span>
                        <strong>
                            <?= formatNumber($species['length'], 'm'); ?>
                        </strong>
                    </div>

                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Altura'); ?></span>
                        <strong>
                            <?= formatNumber($species['height'], 'm'); ?>
                        </strong>
                    </div>

                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Peso'); ?></span>
                        <strong>
                            <?= formatWeight($species['weight']); ?>
                        </strong>
                    </div>
                </div>
            </div>

            <div class="species-characteristics-group">
                <div class="species-characteristics-heading">

                    <div>
                        <h3><?= paleo_text('Características biológicas'); ?></h3>
                        <p><?= paleo_text('Alimentação e ambiente'); ?></p>
                    </div>
                </div>

                <div class="species-characteristics-list">
                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Dieta'); ?></span>
                        <strong>
                            <?= paleo_display(getDietName($species['diet'])); ?>
                        </strong>
                    </div>

                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Habitat'); ?></span>
                        <strong>
                            <?= paleo_display($species['habitat']); ?>
                        </strong>
                    </div>
                </div>
            </div>

            <div class="species-characteristics-group">
                <div class="species-characteristics-heading">
                    <div>
                        <h3><?= paleo_text('Distribuição temporal e geográfica'); ?></h3>
                        <p><?= paleo_text('Quando e onde viveu'); ?></p>
                    </div>
                </div>
                <div class="species-characteristics-list">
                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Período geológico'); ?></span>
                        <strong>
                            <?= speciesGeologicalLink($geologicalTimeByType['periodo'] ?? null); ?>
                        </strong>
                    </div>
                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Época geológica'); ?></span>
                        <strong>
                            <?= speciesGeologicalLink($geologicalTimeByType['epoca'] ?? null); ?>
                        </strong>
                    </div>
                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Idade geológica'); ?></span>
                        <strong>
                            <?= speciesGeologicalLink($geologicalTimeByType['idade'] ?? null); ?>
                        </strong>
                    </div>
                    <div class="species-characteristics-row">
                        <span><?= paleo_text('Continente'); ?></span>
                        <strong>
                            <?= paleo_display($species['continent']); ?>
                        </strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- TAXONOMIA -->

    <section class="species-dark-section species-taxonomy-section">
        <div class="species-dark-content">
            <div class="species-section-title species-section-title-dark">
                <span><?= paleo_text('CLASSIFICAÇÃO CIENTÍFICA'); ?></span>
                <h2><?= paleo_text('Taxonomia'); ?></h2>
            </div>

            <div class="taxonomy-table">
                <?php if (!empty($taxonomy)) { ?>
                    <?php foreach ($taxonomy as $taxon) { ?>
                        <div class="taxonomy-row">
                            <span class="taxonomy-rank">
                                <?= paleo_text(paleo_rank($taxon['rank'])); ?>
                            </span>
                            <span class="taxonomy-name" translate="no">
                                <?= formatValue($taxon['name']); ?>
                            </span>
                        </div>
                    <?php } ?>

                <?php } else { ?>

                    <p class="species-empty-message">
                        <?= paleo_text('Informações taxonômicas não disponíveis.'); ?>
                    </p>
                <?php } ?>
            </div>
        </div>
    </section>

    <!-- COMPORTAMENTO, ECOLOGIA E CURIOSIDADES -->

    <section class="species-content-section species-editorial-section">
        <div class="species-section-title">
            <span><?= paleo_text('CONHECENDO A ESPÉCIE'); ?></span>
            <h2><?= paleo_text('Comportamento e ecologia'); ?></h2>
            <p>
                <?= paleo_text('Explore os hábitos, o ambiente e as características que marcaram a história desta espécie.'); ?>
            </p>
        </div>

        <!-- COMPORTAMENTO -->

        <article class="editorial-block editorial-behavior">
            <div class="editorial-image editorial-behavior-image">
                <?php if (!empty($species['behavior_image_path'])) { ?>
                    <img
                        src="<?= formatValue($species['behavior_image_path']); ?>"
                        alt="<?= paleo_text('Representação do comportamento de ' . $species['name']); ?>"
                        loading="lazy"
                    >
                <?php } ?>

                <span class="editorial-image-caption">
                    <?= paleo_text('COMPORTAMENTO'); ?>
                </span>
            </div>
            <div class="editorial-content editorial-behavior-content">
                <div class="editorial-heading">
                    <span class="editorial-number">01</span>
                    <span class="editorial-label">
                        <?= paleo_text('HÁBITOS E LOCOMOÇÃO'); ?>
                    </span>
                </div>
                <h3><?= paleo_text('Como vivia esta espécie?'); ?></h3>
                <p>
                    <?= paleo_display($species['behavior']); ?>
                </p>
                <div class="editorial-bottom-line"></div>
            </div>
        </article>

        <!-- ECOLOGIA -->

        <article class="editorial-block editorial-ecology">
            <div class="editorial-content editorial-ecology-content">
                <div class="editorial-heading">
                    <span class="editorial-number">02</span>
                    <span class="editorial-label">
                        <?= paleo_text('AMBIENTE E RELAÇÕES ECOLÓGICAS'); ?>
                    </span>
                </div>
                <h3><?= paleo_text('O ambiente em que habitava'); ?></h3>
                <p>
                    <?= paleo_display($species['ecology']); ?>
                </p>
                <div class="editorial-ecology-details">
                    <div>
                        <span><?= paleo_text('HABITAT'); ?></span>
                        <strong>
                            <?= paleo_display($species['habitat']); ?>
                        </strong>
                    </div>
                    <div>
                        <span><?= paleo_text('BIOMA'); ?></span>
                        <strong>
                            <?= paleo_display($species['biome']); ?>
                        </strong>
                    </div>
                </div>
            </div>

            <div class="editorial-image editorial-ecology-image">
                <?php if (!empty($species['ecology_image_path'])) { ?>
                    <img
                        src="<?= formatValue($species['ecology_image_path']); ?>"
                        alt="<?= paleo_text('Representação do ambiente ecológico de ' . $species['name']); ?>"
                        loading="lazy"
                    >
                <?php } ?>
                <span class="editorial-image-caption">
                    <?= paleo_text('CONTEXTO ECOLÓGICO'); ?>
                </span>
            </div>
        </article>

        <!-- CURIOSIDADES -->

        <article class="editorial-curiosities">
            <div class="editorial-curiosities-image">
                <?php if (!empty($species['curiosities_image_path'])) { ?>
                    <img
                        src="<?= formatValue($species['curiosities_image_path']); ?>"
                        alt="<?= paleo_text('Características marcantes de ' . $species['name']); ?>"
                        loading="lazy"
                    >
                <?php } ?>
                <div class="editorial-curiosities-overlay">
                    <span><?= paleo_text('03 — CARACTERÍSTICAS MARCANTES'); ?></span>
                    <h3><?= paleo_text('O que torna esta espécie especial?'); ?></h3>
                </div>
            </div>

            <div class="editorial-curiosities-content">
                <span class="editorial-curiosities-number">03</span>
                <div class="editorial-curiosities-text">
                    <span class="editorial-label">
                        <?= paleo_text('CURIOSIDADES'); ?>
                    </span>
                    <p>
                        <?= paleo_display($species['curiosities']); ?>
                    </p>
                </div>
            </div>
        </article>
    </section>

    <!-- ESPECIES RELACIONADAS -->

    <section class="species-dark-section species-related-section">
        <div class="species-dark-content">
            <div class="species-section-title species-section-title-dark">
                <span><?= paleo_text('COMPARTILHARAM O PASSADO'); ?></span>
                <h2><?= paleo_text('Espécies relacionadas'); ?></h2>
                <p>
                    <?= paleo_text('Conheça outras espécies que podem ter convivido com essa.'); ?>
                </p>
            </div>
            <?php if (!empty($relatedSpecies)) { ?>
                <div class="related-species-grid">
                    <?php foreach ($relatedSpecies as $related) { ?>
                        <a
                            href="index.php?page=species_info&slug=<?= urlencode($related['slug']); ?>"
                            class="related-species-card"
                        >
                            <div class="related-species-image">
                                <?php if (!empty($related['image_path'])) { ?>

                                    <img
                                        src="<?= formatValue($related['image_path']); ?>"
                                        alt="<?= paleo_display($related['name']); ?>"
                                        loading="lazy"
                                    >
                                <?php } ?>
                            </div>
                            <div class="related-species-content">
                                <strong>
                                    <?= paleo_display($related['name']); ?>
                                </strong>
                                <span translate="no">
                                    <?= formatValue($related['scientific_name']); ?>
                                </span>
                                <div class="related-species-link">
                                    <span><?= paleo_text('Conhecer espécie'); ?></span>
                                    <i class="fa-solid fa-arrow-right"></i>
                                </div>
                            </div>
                        </a>
                    <?php } ?>
                </div>
            <?php } else { ?>
                <p class="species-empty-message">
                    <?= paleo_text('Nenhuma espécie relacionada encontrada.'); ?>
                </p>
            <?php } ?>
        </div>
    </section>

    <!-- DESCOBERTA -->

    <section class="species-content-section species-discovery-section">
        <div class="species-section-title">
            <span><?= paleo_text('REGISTRO FOSSILÍFERO'); ?></span>
            <h2><?= paleo_text('Descoberta'); ?></h2>
            <p>
                <?= paleo_text('Conheça os registros e as informações sobre a descoberta dos fósseis desta espécie.'); ?>
            </p>
        </div>

        <div class="discovery-grid">
            <div class="discovery-image">
                <?php if (!empty($species['discovery_image_path'])) { ?>
                    <img
                        src="<?= formatValue($species['discovery_image_path']); ?>"
                        alt="<?= paleo_text('Registro fóssil de ' . $species['name']); ?>"
                        loading="lazy"
                    >
                <?php } ?>

                <span class="discovery-image-caption">
                    <?= paleo_text('REGISTRO FOSSILÍFERO'); ?>
                </span>
            </div>

            <div class="discovery-information">
                <div class="discovery-item">
                    <span><?= paleo_text('ANO DE DESCOBERTA'); ?></span>
                    <strong>
                        <?= formatValue((isset($species['discovery_year']) && (int) $species['discovery_year'] > 0) ? $species['discovery_year'] : null); ?>
                    </strong>
                </div>

                <div class="discovery-item">
                    <span><?= paleo_text('LOCAL DA DESCOBERTA'); ?></span>
                    <strong>
                        <?= paleo_display($species['discovery_local']); ?>
                    </strong>
                </div>

                <div class="discovery-item">
                    <span><?= paleo_text('FORMAÇÃO GEOLÓGICA'); ?></span>
                    <strong>
                        <?= formatValue($species['formation']); ?>
                    </strong>
                </div>

                <div class="discovery-item">
                    <span><?= paleo_text('DESCOBERTO POR'); ?></span>
                    <strong>
                        <?= formatValue($species['discovered_by']); ?>
                    </strong>
                </div>
            </div>
        </div>
    </section>
</main>