<a
    href="index.php?page=species_info&slug=<?= urlencode($species['slug']); ?>"
    class="species-link"
>
    <div class="species-card">
        <div class="species-image">
            <?php if (!empty($species['image_path'])): ?>
                <img src="<?= htmlspecialchars($species['image_path'], ENT_QUOTES, 'UTF-8'); ?>"
                     alt="<?= paleo_text('Representação de ' . $species['name']); ?>"
                     loading="lazy" decoding="async">
            <?php else: ?>
                <span class="species-image-missing"><?= paleo_text('Imagem indisponível'); ?></span>
            <?php endif; ?>
        </div>

        <div class="species-content">
            <div class="species-title">
                <h3 class="species-card-name">
                    <?= paleo_text($species['name'] ?? ''); ?>
                </h3>
                <p class="species-card-scientific" translate="no">
                    <?= htmlspecialchars(
                        $species['scientific_name'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ); ?>
                </p>
            </div>

            <dl class="species-info">
                <div class="info-item">
                    <dt class="sr-only"><?= paleo_text('Dieta'); ?></dt>
                    <dd>
                        <?php
                        $dietNames = [
                            'carnívoro' => 'Carnívoro',
                            'herbívoro' => 'Herbívoro',
                            'onívoro' => 'Onívoro',
                            'piscívoro' => 'Piscívoro',
                            'insetívoro' => 'Insetívoro',
                            'filtrador' => 'Filtrador',
                            'detritívoro' => 'Detritívoro'
                        ];

                        echo paleo_text($dietNames[$species['diet'] ?? ''] ?? 'Não informada');
                        ?>
                    </dd>
                </div>

                <div class="info-item">
                    <dt class="sr-only"><?= paleo_text(!empty($species['epoch_name']) ? 'Época' : (!empty($species['period_name']) ? 'Período' : 'Tempo geológico')); ?></dt>
                    <dd>
                        <?= paleo_text(($species['epoch_name'] ?? '') ?: (($species['period_name'] ?? '') ?: 'Não informado')); ?>
                    </dd>
                </div>

                <div class="info-item">
                    <dt class="sr-only"><?= paleo_text('Onde viveu'); ?></dt>
                    <dd>
                        <?= paleo_text($species['continent'] ?? 'Não informado'); ?>
                    </dd>
                </div>
            </dl>

            <div class="species-card-cta" aria-hidden="true">
                <span class="species-card-arrow"><?= paleo_text('→'); ?></span>
            </div>
        </div>
    </div>
</a>
