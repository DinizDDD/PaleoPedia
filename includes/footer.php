<footer class="footer">
    <div class="footer-main">
        <div class="footer-brand">
            <a href="index.php?page=home" class="footer-logo">
                <img src="assets/images/logo.png" alt="<?= paleo_text('Logo Paleopedia'); ?>">
                <span>PALEOPEDIA</span>
            </a>

            <p>
                <?= paleo_text('Transformando conhecimento científico em uma jornada pelo passado. Explore a história da vida e descubra os segredos da Terra.'); ?>
            </p>
        </div>

        <div class="footer-navigation">
            <h3><?= paleo_text('NAVEGAÇÃO'); ?></h3>

            <a href="index.php?page=home">Home</a>
            <a href="index.php?page=species"><?= paleo_text('Espécies'); ?></a>
            <a href="index.php?page=period"><?= paleo_text('Períodos'); ?></a>
        </div>

        <div class="footer-about">
            <h3><?= paleo_text('SOBRE O PROJETO'); ?></h3>

            <p>
                <?= paleo_text('Um espaço dedicado à divulgação do conhecimento paleontológico, reunindo informações sobre espécies extintas, fósseis e períodos geológicos.'); ?>
            </p>
        </div>
    </div>

    <div class="footer-bottom">
        <p>
            <?= paleo_text('Desenvolvido por:'); ?> Davi Diniz Dalevedo
        </p>

        <p>
            Etec Antonio Devisate
        </p>

        <span>
            © <?= date('Y'); ?> Paleopedia. <?= paleo_text('Todos os direitos reservados.'); ?>
        </span>
    </div>
</footer>
