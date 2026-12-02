<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * 規約系ページ共通の文書レイアウト
 * - PC：本文＋追従サイドバー（文書情報・目次・お問い合わせ導線）
 * - SP：タイトル下に日付、本文前に折りたたみ目次、末尾にお問い合わせ導線
 */
function mytheme_legal_external_link(string $url, string $label): string {
    return '<a href="' . esc_url($url) . '" target="_blank" rel="noopener noreferrer">' . esc_html($label) . '<span class="legal-doc-external" aria-hidden="true">↗</span><span class="screen-reader-text">（新しいタブで開きます）</span></a>';
}

function mytheme_legal_contact_url(): string {
    return function_exists('mytheme_get_page_url_by_path')
        ? mytheme_get_page_url_by_path('contact', home_url('/contact/'))
        : home_url('/contact/');
}

function mytheme_legal_privacy_url(): string {
    return function_exists('mytheme_get_page_url_by_path')
        ? mytheme_get_page_url_by_path('privacy-policy', home_url('/privacy-policy/'))
        : home_url('/privacy-policy/');
}

/**
 * @param array{
 *   lead:string,
 *   dates:array{established:string,updated:string},
 *   sections:array<int,array{id:string,title:string,html:string,badge?:string,toc_title?:string}>,
 *   contact_text:string
 * } $doc
 */
function mytheme_render_legal_document_page(array $doc): void {
    $sections = $doc['sections'];
    $dates = $doc['dates'];

    $render_toc = static function () use ( $sections ) {
        ?>
        <ol class="legal-doc-toc__list">
            <?php foreach ( $sections as $i => $section ) : ?>
                <li class="legal-doc-toc__item"><a class="legal-doc-toc__link" href="#<?php echo esc_attr($section['id']); ?>"><span class="legal-doc-toc__num"><?php echo (int) $i + 1; ?>.</span><?php echo esc_html($section['toc_title'] ?? $section['title']); ?></a></li>
            <?php endforeach; ?>
        </ol>
        <?php
    };

    while ( have_posts() ) :
        the_post();
        ?>
        <article <?php post_class('page-content legal-doc-page'); ?>>
            <?php if ( function_exists('mytheme_breadcrumb') ) : ?>
                <?php mytheme_breadcrumb(); ?>
            <?php endif; ?>

            <header class="page-header legal-doc-page__header">
                <h1 class="page-title"><?php the_title(); ?></h1>
                <p class="legal-doc-page__dates">制定日：<?php echo esc_html($dates['established']); ?>　最終更新日：<?php echo esc_html($dates['updated']); ?></p>
                <p class="legal-doc-page__lead"><?php echo esc_html($doc['lead']); ?></p>
            </header>

            <div class="legal-doc-layout">
                <div class="legal-doc-main">
                    <details class="legal-doc-toc legal-doc-toc--inline">
                        <summary class="legal-doc-toc__summary">目次（全<?php echo count($sections); ?>項目）</summary>
                        <nav class="legal-doc-toc__nav" aria-label="目次">
                            <?php $render_toc(); ?>
                        </nav>
                    </details>

                    <div class="legal-doc-card legal-doc-body">
                        <?php foreach ( $sections as $i => $section ) : ?>
                            <section class="legal-doc-section" aria-labelledby="<?php echo esc_attr($section['id']); ?>">
                                <h2 class="legal-doc-section__title" id="<?php echo esc_attr($section['id']); ?>">
                                    <?php echo esc_html(((int) $i + 1) . '. ' . $section['title']); ?>
                                    <?php if ( ! empty($section['badge']) ) : ?>
                                        <span class="legal-doc-badge"><?php echo esc_html($section['badge']); ?></span>
                                    <?php endif; ?>
                                </h2>
                                <div class="legal-doc-section__body">
                                    <?php echo $section['html']; // テンプレート内の固定文面 ?>
                                </div>
                            </section>
                        <?php endforeach; ?>
                    </div>
                </div>

                <aside class="legal-doc-side" aria-label="文書情報と目次">
                    <section class="legal-doc-card legal-doc-side__block legal-doc-side__block--info" aria-labelledby="legal-doc-info-title">
                        <h2 id="legal-doc-info-title" class="legal-doc-side__title">文書情報</h2>
                        <dl class="legal-doc-info">
                            <div class="legal-doc-info__row"><dt>制定日</dt><dd><?php echo esc_html($dates['established']); ?></dd></div>
                            <div class="legal-doc-info__row"><dt>最終更新日</dt><dd><?php echo esc_html($dates['updated']); ?></dd></div>
                        </dl>
                    </section>

                    <nav class="legal-doc-card legal-doc-side__block legal-doc-toc legal-doc-toc--side" aria-labelledby="legal-doc-toc-title">
                        <h2 id="legal-doc-toc-title" class="legal-doc-side__title">目次</h2>
                        <?php $render_toc(); ?>
                    </nav>

                    <section class="legal-doc-side__block legal-doc-contact" aria-labelledby="legal-doc-contact-title">
                        <h2 id="legal-doc-contact-title" class="legal-doc-side__title">お問い合わせ窓口</h2>
                        <p class="legal-doc-contact__text"><?php echo $doc['contact_text']; // テンプレート内の固定文面 ?></p>
                        <a class="legal-doc-contact__btn" href="<?php echo esc_url(mytheme_legal_contact_url()); ?>">お問い合わせページへ</a>
                    </section>
                </aside>
            </div>
        </article>
        <?php
    endwhile;
}
