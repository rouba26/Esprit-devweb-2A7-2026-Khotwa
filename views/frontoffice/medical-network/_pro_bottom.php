</main>
<?php require_once FRONT_INC . 'public_footer.php'; require_once FRONT_INC . 'scripts.php'; ?>
<script src="js/home-template.js?v=58"></script>
<script src="<?= so_asset('js/khotwa-places.js') ?>"></script>
<?php if (!empty($proCalendar)): ?><script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script><?php endif; ?>
<?php if (!empty($proMap)): ?><script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<?php if (!empty($proCalendar) || !empty($proMap)): ?><script src="js/medical-tools.js"></script><?php endif; ?>
<?php if (!empty($proAgendaFilter)): ?><script src="js/medical-network.js"></script><?php endif; ?>
<?php if (!empty($proSearch)): ?><script src="js/pro-pages.js"></script><?php endif; ?>
</body>
</html>
