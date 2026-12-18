<?php
/**
 * Native WordPress discussion for the article reading layout.
 *
 * @package Cleanique
 */

if (post_password_required()) {
    return;
}
?>
<div id="comments">
    <?php if (have_comments()) : ?>
        <h2><?php esc_html_e('Diskusi artikel', 'cleanique'); ?></h2>
        <ol class="clq-article-comment-list">
            <?php wp_list_comments(['style' => 'ol', 'short_ping' => true, 'avatar_size' => 40]); ?>
        </ol>
        <?php the_comments_pagination(['screen_reader_text' => __('Halaman komentar', 'cleanique')]); ?>
    <?php endif; ?>

    <?php if (comments_open()) : ?>
        <?php comment_form([
            'title_reply' => __('Tulis komentar', 'cleanique'),
            'title_reply_before' => '<h2 id="reply-title" class="comment-reply-title">',
            'title_reply_after' => '</h2>',
            'label_submit' => __('Kirim komentar', 'cleanique'),
            'class_submit' => 'clq-link clq-link--primary',
        ]); ?>
    <?php elseif (have_comments()) : ?>
        <p><?php esc_html_e('Komentar untuk artikel ini telah ditutup.', 'cleanique'); ?></p>
    <?php endif; ?>
</div>
