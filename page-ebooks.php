<?php
/**
 * Template Name: 電子書籍（本棚）
 */
if ( ! defined( 'ABSPATH' ) ) exit;
get_header();

$ebooks = function_exists('mytheme_get_ebooks') ? mytheme_get_ebooks() : [];
$lang = function_exists('mytheme_get_ebooks_lang') ? mytheme_get_ebooks_lang() : 'ja';
$ebooks = is_array($ebooks) ? $ebooks : [];
$buy_labels = [
    'ja' => 'Amazonで購入（日本語版）',
    'en' => 'Amazonで購入（English）',
];
?>

<?php while ( have_posts() ) : the_post(); ?>
<article class="page-content ebooks-page ebooks-lang-scope" data-ebooks-lang="<?php echo esc_attr($lang); ?>">
    <?php if ( function_exists('mytheme_breadcrumb') ) mytheme_breadcrumb(); ?>

    <header class="page-header ebooks-page__header">
        <h1 class="page-title"><?php the_title(); ?></h1>
        <div class="ebooks-page__intro">
            <p class="ebooks-page__lead">Kindleで出版した電子書籍をまとめています。<span class="ebooks-page__lead-more">教育現場での実践とビジネスでの経験を体系化したシリーズです。</span></p>
            <?php if ( $ebooks ) : ?>
                <p class="ebooks-page__count">全<?php echo esc_html((string) count($ebooks)); ?>冊（PR）</p>
            <?php endif; ?>
        </div>
    </header>

    <div class="ebooks-toolbar">
        <div class="ebooks-lang-switch" role="group" aria-label="表示言語">
            <button type="button" class="ebooks-lang-switch__btn<?php echo $lang === 'ja' ? ' is-active' : ''; ?>" data-ebooks-lang="ja" aria-pressed="<?php echo $lang === 'ja' ? 'true' : 'false'; ?>">日本語</button>
            <button type="button" class="ebooks-lang-switch__btn<?php echo $lang === 'en' ? ' is-active' : ''; ?>" data-ebooks-lang="en" aria-pressed="<?php echo $lang === 'en' ? 'true' : 'false'; ?>">English</button>
        </div>
        <p class="ebooks-toolbar__note">※ 購入リンクは Amazon Kindle ストア（外部サイト）へ移動します</p>
    </div>

    <?php if ( trim((string) get_the_content()) !== '' ) : ?>
        <div class="page-body">
            <?php the_content(); ?>
        </div>
    <?php endif; ?>

    <?php if ( $ebooks ) : ?>
        <div class="ebook-list">
            <?php foreach ( $ebooks as $book ) :
                $store = isset($book['store']) ? (string) $book['store'] : 'Kindle';
                $editions = [
                    'ja' => mytheme_get_ebook_edition($book, 'ja'),
                    'en' => mytheme_get_ebook_edition($book, 'en'),
                ];
                ?>
                <article class="ebook-item">
                    <?php foreach ( $editions as $edition_lang => $edition ) :
                        if ( ! $edition ) continue;
                        $theme = (string) ($edition['theme'] ?? ($editions['ja']['theme'] ?? ''));
                        $url = (string) ($edition['url'] ?? '');
                        ?>
                        <div class="ebook-edition ebook-item__inner" data-lang="<?php echo esc_attr($edition_lang); ?>" lang="<?php echo esc_attr($edition_lang); ?>">
                            <div class="ebook-item__media">
                                <?php if ( ! empty($edition['cover']) ) : ?>
                                    <?php echo mytheme_picture_tag((string) $edition['cover'], (string) ($edition['title'] ?? ''), 'ebook-item__cover', 'lazy'); ?>
                                <?php endif; ?>
                            </div>

                            <div class="ebook-item__head">
                                <p class="ebook-item__badges">
                                    <span class="ebook-item__badge"><?php echo esc_html($store); ?></span>
                                    <?php if ( $theme !== '' ) : ?>
                                        <span class="ebook-item__badge ebook-item__badge--theme"><?php echo esc_html($theme); ?></span>
                                    <?php endif; ?>
                                </p>
                                <h2 class="ebook-item__title"><?php echo esc_html((string) ($edition['title'] ?? '')); ?></h2>
                                <?php if ( ! empty($edition['subtitle']) ) : ?>
                                    <p class="ebook-item__subtitle"><?php echo esc_html((string) $edition['subtitle']); ?></p>
                                <?php endif; ?>
                            </div>

                            <?php if ( ! empty($edition['description']) ) : ?>
                                <p class="ebook-item__description"><?php echo esc_html((string) $edition['description']); ?></p>
                            <?php endif; ?>

                            <?php if ( $url !== '' ) : ?>
                                <div class="ebook-item__actions">
                                    <a class="ebook-item__btn" href="<?php echo esc_url($url); ?>" target="_blank" rel="noopener noreferrer sponsored" lang="ja"><?php echo esc_html($buy_labels[$edition_lang]); ?><span class="ebook-item__btn-icon" aria-hidden="true"></span><span class="screen-reader-text">（新しいタブで開きます）</span></a>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>
        </div>
    <?php else : ?>
        <p>準備中です。</p>
    <?php endif; ?>
</article>
<?php endwhile; ?>

<?php get_footer(); ?>
