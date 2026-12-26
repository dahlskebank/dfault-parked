<?php
// =====================================================================
//  partials/footer.php — footer, page scripts and closing tags
// =====================================================================
/**
 * Set by config.php and the page (see partials/head.php):
 * @var array  $settings
 * @var string $domain
 * @var array  $scripts
 */
isset($settings) || exit; // opened directly in a browser: show nothing
?>

		<footer class="site-footer">
			<p>
				<?= site_link('dfault.it', 'D-FAULT PENDING', 'D-FAULT PARKED', $domain) ?><br>
				<span class="wide-only">Copyright</span> &copy; 2005&ndash;<?= date('Y') ?> &middot; <a href="/" title="<?= e($settings['title']) ?>"><?= e($settings['title']) ?></a><br>
				<?= site_link('dahlskebank.com', 'Dahlske Bank', 'Powered by dB', $domain) ?> /
				<?= site_link('danieldahl.com', 'Daniel Dahl', 'Fueled by dD', $domain) ?> /
				<?= site_link('dxd.no', 'deus ex Dahl', 'Pinnacle of dxD', $domain) ?>
			</p>
		</footer>

	</div>
<?php foreach ($scripts as $src): ?>
	<script src="<?= e(asset($src)) ?>"></script>
<?php endforeach; ?>
</body>

</html>
