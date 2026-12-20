<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * お問い合わせページ（サイト統一デザインのフォーム）
 * - 送信先は Google フォームの回答受付（formResponse）。回答は従来どおり Google フォーム側に蓄積される
 * - Google フォームの質問を変えた場合は、entry ID と種別の選択肢をここで合わせる
 */
function mytheme_contact_form_config(): array {
    $form_base = 'https://docs.google.com/forms/d/e/1FAIpQLScqVHkNI964wHIhNvU4lOIH-X-kfyLXpftRV2kAP4RMbMDAcQ';

    return [
        'action'        => $form_base . '/formResponse',
        'fallback_url'  => $form_base . '/viewform',
        'fields'        => [
            'name'    => 'entry.762629231',
            'email'   => 'entry.562880825',
            'type'    => 'entry.1997541003',
            'detail'  => 'entry.2045450933',
            'consent' => 'entry.317771654',
        ],
        'consent_value' => '同意します',
        'types'         => [
            '仕事・開発のご依頼・ご相談',
            '取材・掲載のご相談',
            'サイト内容に関するご質問',
            'Angle Lab（アプリ）',
            '不具合のご報告',
            'その他',
        ],
        // ?inquiry=キー で開いたときに初期選択する種別（Angle Lab のサポートページなどからの導線）
        'type_presets'  => [
            'angle-lab' => 'Angle Lab（アプリ）',
        ],
        'established'   => '2026.01.16',
        'updated'       => '2026.01.16',
    ];
}

function mytheme_render_contact_page(): void {
    $config = mytheme_contact_form_config();
    $fields = $config['fields'];
    $preset_key = isset($_GET['inquiry']) ? sanitize_key(wp_unslash($_GET['inquiry'])) : '';
    $preset_type = (string) ($config['type_presets'][$preset_key] ?? '');
    $privacy_url = function_exists('mytheme_get_page_url_by_path')
        ? mytheme_get_page_url_by_path('privacy-policy', home_url('/privacy-policy/'))
        : home_url('/privacy-policy/');
    $privacy_link = '<a href="' . esc_url($privacy_url) . '" target="_blank" rel="noopener noreferrer">プライバシーポリシー<span class="screen-reader-text">（新しいタブで開きます）</span></a>';
    $fallback_link = '<a href="' . esc_url($config['fallback_url']) . '" target="_blank" rel="noopener noreferrer external">Googleフォーム<span class="contact-only-pc">（別タブ）</span><span class="screen-reader-text">（新しいタブで開きます）</span></a>';
    ?>
    <div class="contact-layout">
        <section class="contact-card contact-form-card" aria-labelledby="contact-form-title">
            <div class="contact-form-card__head">
                <h2 id="contact-form-title" class="contact-form-card__title">お問い合わせフォーム</h2>
                <p class="contact-form-card__note"><span aria-hidden="true">*</span> <span class="contact-only-pc">は必須項目です</span><span class="contact-only-sp">必須</span></p>
            </div>

            <form class="contact-form-ui" action="<?php echo esc_url($config['action']); ?>" method="post" novalidate data-contact-form>
                <div class="contact-field">
                    <label class="contact-field__label" for="contact-name">お名前（任意）</label>
                    <input class="contact-field__control" id="contact-name" name="<?php echo esc_attr($fields['name']); ?>" type="text" autocomplete="name" placeholder="例：山田 太郎" maxlength="100">
                </div>

                <div class="contact-field">
                    <label class="contact-field__label" for="contact-email">メールアドレス <span class="contact-field__req" aria-hidden="true">*</span></label>
                    <input class="contact-field__control" id="contact-email" name="<?php echo esc_attr($fields['email']); ?>" type="email" inputmode="email" autocomplete="email" placeholder="example@email.com" required aria-describedby="contact-email-error" maxlength="254">
                    <p class="contact-field__error" id="contact-email-error" hidden></p>
                </div>

                <div class="contact-field">
                    <label class="contact-field__label" for="contact-type">お問い合わせ種別 <span class="contact-field__req" aria-hidden="true">*</span></label>
                    <div class="contact-field__select">
                        <select class="contact-field__control" id="contact-type" name="<?php echo esc_attr($fields['type']); ?>" required aria-describedby="contact-type-error">
                            <option value="">選択してください</option>
                            <?php foreach ( $config['types'] as $type ) : ?>
                                <option value="<?php echo esc_attr($type); ?>"<?php selected($type, $preset_type); ?>><?php echo esc_html($type); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <p class="contact-field__error" id="contact-type-error" hidden></p>
                </div>

                <div class="contact-field">
                    <label class="contact-field__label" for="contact-detail">お問い合わせ詳細 <span class="contact-field__req" aria-hidden="true">*</span></label>
                    <textarea class="contact-field__control contact-field__control--textarea" id="contact-detail" name="<?php echo esc_attr($fields['detail']); ?>" rows="6" placeholder="お問い合わせ内容をご記入ください" required aria-describedby="contact-detail-error" maxlength="5000"></textarea>
                    <p class="contact-field__error" id="contact-detail-error" hidden></p>
                </div>

                <div class="contact-consent">
                    <p class="contact-consent__text">
                        <span class="contact-only-pc">個人情報の取り扱いについては、<?php echo $privacy_link; ?>をご確認ください。</span>
                        <span class="contact-only-sp"><?php echo $privacy_link; ?>をご確認のうえ同意してください。</span>
                    </p>
                    <label class="contact-consent__check" for="contact-consent">
                        <input class="contact-consent__input" id="contact-consent" name="<?php echo esc_attr($fields['consent']); ?>" type="checkbox" value="<?php echo esc_attr($config['consent_value']); ?>" required aria-describedby="contact-consent-error">
                        <span class="contact-consent__label"><span class="contact-only-pc">プライバシーポリシーを確認し、</span>個人情報の取り扱いに同意します&nbsp;<span class="contact-field__req" aria-hidden="true">*</span></span>
                    </label>
                    <p class="contact-field__error" id="contact-consent-error" hidden></p>
                </div>

                <div class="contact-hp" aria-hidden="true">
                    <label for="contact-website">このフィールドは空のままにしてください</label>
                    <input id="contact-website" type="text" tabindex="-1" autocomplete="off" data-contact-hp>
                </div>

                <p class="contact-form-ui__status" role="status" aria-live="polite" hidden data-contact-status></p>

                <div class="contact-form-ui__actions">
                    <button class="contact-btn contact-btn--primary" type="submit" data-contact-submit>送信する <span aria-hidden="true">⊳</span></button>
                    <button class="contact-btn contact-btn--ghost" type="reset">入力内容をクリア</button>
                </div>
            </form>

            <div class="contact-done" tabindex="-1" hidden data-contact-done>
                <p class="contact-done__title">送信が完了しました</p>
                <p class="contact-done__text">お問い合わせありがとうございます。内容を確認のうえ、ご入力いただいたメールアドレス宛に返信いたします。</p>
            </div>
        </section>

        <aside class="contact-side" aria-label="お問い合わせについて">
            <section class="contact-card contact-side__block contact-side__block--reply" aria-labelledby="contact-reply-title">
                <h2 id="contact-reply-title" class="contact-side__title">
                    <svg class="contact-side__icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M3 6h18v12H3z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/><path d="m3 7 9 6 9-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                    返信について
                </h2>
                <ul class="contact-side__list">
                    <li>内容を確認のうえ、ご入力いただいたメールアドレス宛に返信いたします。</li>
                    <li>ご返信まで数日お時間をいただく場合があります。</li>
                </ul>
            </section>

            <section class="contact-card contact-side__block contact-side__block--privacy" aria-labelledby="contact-privacy-title">
                <h2 id="contact-privacy-title" class="contact-side__title">
                    <svg class="contact-side__icon contact-only-pc" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M12 3 5 6v5c0 4.4 3 8.4 7 10 4-1.6 7-5.6 7-10V6z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>
                    個人情報の取り扱い
                </h2>
                <p class="contact-side__text contact-only-pc">お問い合わせで取得した情報は、回答および必要な連絡の目的にのみ利用します。詳しくは「<?php echo $privacy_link; ?>」をご確認ください。</p>
                <p class="contact-side__text contact-only-sp">取得した情報は回答・連絡のみに使用します。（制定・更新日：<?php echo esc_html($config['updated']); ?>）</p>
                <p class="contact-side__dates contact-only-pc">制定日：<?php echo esc_html($config['established']); ?><br>最終更新日：<?php echo esc_html($config['updated']); ?></p>
                <p class="contact-side__fallback contact-only-sp">送信できない場合は <?php echo $fallback_link; ?> をご利用ください。</p>
            </section>

            <section class="contact-side__block contact-side__block--fallback contact-only-pc" aria-labelledby="contact-fallback-title">
                <p id="contact-fallback-title" class="contact-side__fallback-title">外部フォームをご利用の場合</p>
                <p class="contact-side__fallback-text">送信がうまくいかない場合は、<?php echo $fallback_link; ?>からもお送りいただけます。</p>
            </section>
        </aside>
    </div>
    <?php
}
