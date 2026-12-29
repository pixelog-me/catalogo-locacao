<?php
defined( 'ABSPATH' ) || exit;
$canvas = CLV_Catalog::is_canvas();
$main = $canvas ? 'main' : 'div';
?>
<div class="clv-catalog" data-clv-catalog data-api="<?php echo esc_url( rest_url( CLV_Catalog::API . '/' ) ); ?>">
	<header class="clv-bar">
		<?php if ( $canvas ) : ?>
			<a class="clv-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><img src="<?php echo esc_url( CLV_URL . 'assets/images/lubarbe-logo.svg' ); ?>" width="664" height="150" alt="LuBarbe Noivas"></a>
			<h1 class="clv-sr">Catálogo LuBarbe</h1>
		<?php endif; ?>
		<form class="clv-search" role="search">
			<label class="clv-sr" for="<?php echo esc_attr( $id ); ?>search">Buscar por nome ou código</label>
			<?php echo CLV_Catalog::icon( 'search' ); ?>
			<input id="<?php echo esc_attr( $id ); ?>search" type="search" name="search" maxlength="100" autocomplete="off" placeholder="Buscar por nome ou código">
		</form>
		<button type="button" class="clv-btn clv-btn-line clv-selection-open"><?php echo CLV_Catalog::icon( 'shopping-bag' ); ?><span class="clv-selection-label">Minha lista</span><span class="clv-count" aria-label="peças na lista">0</span></button>
	</header>

	<div class="clv-layout">
		<aside class="clv-side" aria-label="Filtros">
			<div class="clv-filters">
				<details class="clv-group" data-group="category" open hidden><summary>Categoria<?php echo CLV_Catalog::icon( 'chevron-down' ); ?></summary><div class="clv-options"></div></details>
				<details class="clv-group" data-group="size" open hidden><summary>Tamanho<?php echo CLV_Catalog::icon( 'chevron-down' ); ?></summary><div class="clv-options clv-options-inline"></div></details>
				<details class="clv-group" data-group="color" open hidden><summary>Cor<?php echo CLV_Catalog::icon( 'chevron-down' ); ?></summary><div class="clv-options"></div></details>
				<details class="clv-group" data-group="price" open hidden><summary>Preço<?php echo CLV_Catalog::icon( 'chevron-down' ); ?></summary>
					<form class="clv-price-form">
						<div><label for="<?php echo esc_attr( $id ); ?>min">De (R$)</label><input id="<?php echo esc_attr( $id ); ?>min" name="min_price" type="number" inputmode="decimal" min="0" max="99999999.99" step="0.01"></div>
						<div><label for="<?php echo esc_attr( $id ); ?>max">Até (R$)</label><input id="<?php echo esc_attr( $id ); ?>max" name="max_price" type="number" inputmode="decimal" min="0" max="99999999.99" step="0.01"></div>
						<button class="clv-sr" type="submit">Filtrar por preço</button>
					</form>
				</details>
			</div>
		</aside>

		<<?php echo $main; ?> class="clv-results"<?php echo $canvas ? ' id="clv-main" tabindex="-1"' : ''; ?>>
			<div class="clv-toolbar">
				<p class="clv-result-count" role="status" aria-live="polite">Carregando…</p>
				<button type="button" class="clv-btn clv-btn-line clv-filters-open"><?php echo CLV_Catalog::icon( 'sliders-horizontal' ); ?><span>Filtros</span><span class="clv-filter-count" hidden></span></button>
				<label class="clv-sort"><span>Ordenar</span><span class="clv-select"><select class="clv-order"><option value="relevance">Mais recentes</option><option value="price_asc">Menor preço</option><option value="price_desc">Maior preço</option></select><?php echo CLV_Catalog::icon( 'chevron-down' ); ?></span></label>
			</div>
			<div class="clv-active-filters" aria-label="Filtros aplicados" hidden></div>
			<div class="clv-feedback" role="alert" hidden><p></p><button class="clv-btn clv-btn-line clv-retry" type="button">Tentar novamente</button></div>
			<div class="clv-grid" aria-busy="true"></div>
			<nav class="clv-pagination" aria-label="Páginas do catálogo" hidden><button class="clv-icon-btn clv-prev" type="button" aria-label="Página anterior"><?php echo CLV_Catalog::icon( 'chevron-left' ); ?></button><span class="clv-page-label"></span><button class="clv-icon-btn clv-next" type="button" aria-label="Próxima página"><?php echo CLV_Catalog::icon( 'chevron-right' ); ?></button></nav>
			<noscript><p>Ative o JavaScript do navegador para ver as peças.</p></noscript>
			<p class="clv-footnote">Adicionar uma peça à visita não reserva a locação.</p>
		</<?php echo $main; ?>>
	</div>

	<dialog class="clv-dialog clv-product-dialog" aria-labelledby="<?php echo esc_attr( $id ); ?>product-title">
		<button class="clv-icon-btn clv-close" type="button" aria-label="Fechar detalhes"><?php echo CLV_Catalog::icon( 'x' ); ?></button>
		<div class="clv-gallery"></div>
		<div class="clv-product-info"><h2 id="<?php echo esc_attr( $id ); ?>product-title" class="clv-product-title"></h2><div class="clv-product-body"></div></div>
	</dialog>

	<dialog class="clv-dialog clv-drawer clv-selection-dialog" aria-labelledby="<?php echo esc_attr( $id ); ?>list-title">
		<div class="clv-drawer-head"><h2 id="<?php echo esc_attr( $id ); ?>list-title">Minha lista</h2><button class="clv-icon-btn clv-close" type="button" aria-label="Fechar lista"><?php echo CLV_Catalog::icon( 'x' ); ?></button></div>
		<p class="clv-selection-status" role="status" aria-live="polite"></p>
		<button class="clv-btn clv-btn-line clv-selection-retry" type="button" hidden>Tentar novamente</button>
		<ul class="clv-selection-items"></ul>
		<button class="clv-btn clv-btn-solid clv-selection-book" type="button" hidden>Agendar visita</button>
		<p class="clv-drawer-note">As peças ficam salvas neste aparelho. A lista não reserva a locação.</p>
	</dialog>

	<dialog class="clv-dialog clv-drawer clv-filters-dialog" aria-labelledby="<?php echo esc_attr( $id ); ?>filters-title">
		<div class="clv-drawer-head"><h2 id="<?php echo esc_attr( $id ); ?>filters-title">Filtros</h2><button class="clv-icon-btn clv-close" type="button" aria-label="Fechar filtros"><?php echo CLV_Catalog::icon( 'x' ); ?></button></div>
		<div class="clv-filters-slot"></div>
		<button type="button" class="clv-btn clv-btn-solid clv-filters-apply">Ver peças</button>
	</dialog>

	<dialog class="clv-dialog clv-booking-dialog" aria-labelledby="<?php echo esc_attr( $id ); ?>visit-title">
		<button class="clv-icon-btn clv-close" type="button" aria-label="Fechar agendamento"><?php echo CLV_Catalog::icon( 'x' ); ?></button>
		<?php include CLV_PATH . 'templates/booking.php'; ?>
	</dialog>
	<div class="clv-toast-region" aria-label="Notificações"></div>
</div>
