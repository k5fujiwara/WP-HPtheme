<?php
if ( ! defined('ABSPATH') ) exit;

require_once __DIR__ . '/document-layout.php';

/**
 * 免責事項 / 広告表記
 * - 文面の編集はこのファイルだけでOK（項目を足すと目次も自動で増える）
 */
function mytheme_disclaimer_dates(): array {
    return [
        'established' => '2026-01-16',
        'updated'     => '2026-12-02',
    ];
}

/**
 * @return array<int,array{id:string,title:string,html:string,badge?:string,toc_title?:string}>
 */
function mytheme_disclaimer_sections(string $contact_url): array {
    return [
        [
            'id'    => 'disclaimer-general',
            'title' => '免責事項',
            'html'  =>
                '<p>当サイトに掲載する情報は、可能な限り正確かつ最新の内容を提供するよう努めていますが、その正確性・完全性・安全性等を保証するものではありません。</p>' .
                '<p>当サイトの情報を利用したことにより生じた損害等について、当サイトは一切の責任を負いかねます。</p>' .
                '<p>掲載内容は予告なく変更・削除される場合があります。</p>',
        ],
        [
            'id'    => 'disclaimer-links',
            'title' => '外部リンクについて',
            'html'  => '<p>当サイトには外部サイトへのリンクが含まれる場合があります。リンク先サイトで提供される情報・サービス等について、当サイトは一切の責任を負いません。</p>',
        ],
        [
            'id'        => 'disclaimer-ads',
            'title'     => '広告表記（PR）',
            'badge'     => 'PR',
            'html'      => '<p>当サイトは、第三者配信の広告サービス（Google AdSense）を利用する場合があります。広告により当サイト運営者が収益を得ることがあります。</p>',
        ],
        [
            'id'        => 'disclaimer-affiliate',
            'title'     => '商品紹介・アフィリエイトについて（PR）',
            'toc_title' => '商品紹介・アフィリエイト',
            'badge'     => 'PR',
            'html'      =>
                '<ul>' .
                '<li>当サイトでは、当サイト運営者の電子書籍等（自己の商品・サービス）を紹介・販売する場合があります。</li>' .
                '<li>また、書籍等の紹介において、アフィリエイトリンク（成果報酬型のリンク）を利用する場合があります。</li>' .
                '<li>商品・サービスの購入、契約、支払い、配送、返金等は各販売元の規約に基づきます。最新の情報は販売元の公式ページでご確認ください。</li>' .
                '</ul>' .
                '<p class="legal-doc-note legal-doc-note--notice">当サイトは、Amazonアソシエイト・プログラムの参加者です。</p>',
        ],
        [
            'id'    => 'disclaimer-copyright',
            'title' => '著作権について',
            'html'  => '<p>当サイトに掲載している文章・画像等の著作物の無断転載を禁止します。引用の際は、引用元の明示等、適切な範囲で行ってください。</p>',
        ],
        [
            'id'    => 'disclaimer-contact',
            'title' => 'お問い合わせ',
            'html'  => '<p>当サイトへのお問い合わせは、「<a href="' . esc_url($contact_url) . '">お問い合わせ</a>」ページよりご連絡ください。</p>',
        ],
    ];
}

function mytheme_render_disclaimer_page(): void {
    mytheme_render_legal_document_page([
        'lead'         => '当サイト（「' . get_bloginfo('name') . '」、以下「当サイト」）の免責事項および広告表記は以下のとおりです。',
        'dates'        => mytheme_disclaimer_dates(),
        'sections'     => mytheme_disclaimer_sections(mytheme_legal_contact_url()),
        'contact_text' => '掲載内容や著作権・広告表記に関するご連絡は、お問い合わせフォームよりお願いいたします。個人情報の取り扱いは<a href="' . esc_url(mytheme_legal_privacy_url()) . '">プライバシーポリシー</a>をご確認ください。',
    ]);
}
