<?php
/**
 * Social networks registry & ultra-optimized inline SVG icon dictionary (40+ networks).
 *
 * Zero FontAwesome or external icon font requests: every icon is rendered as
 * a lightweight inline SVG path.
 *
 * @package Share2SocialWP\Modules
 */

declare(strict_types=1);

namespace Share2SocialWP\Modules;

use Share2SocialWP\Core\Options;
use Share2SocialWP\Core\Security;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Networks
 */
final class Networks {

	/**
	 * Cached network definitions.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static ?array $definitions = null;

	/**
	 * Return all 42 supported social networks and actions.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null !== self::$definitions ) {
			return self::$definitions;
		}

		self::$definitions = array(
			'facebook'   => array(
				'slug'      => 'facebook',
				'label'     => 'Facebook',
				'color'     => '#1877F2',
				'share_url' => 'https://www.facebook.com/sharer/sharer.php?u={url}',
				'is_action' => false,
				'svg'       => '<path d="M14 13.5h2.5l1-4H14v-2c0-1.03 0-2 2-2h1.5V2.14c-.326-.043-1.557-.14-2.857-.14C11.928 2 10 3.657 10 6.7v2.8H7v4h3V22h4v-8.5z"/>',
			),
			'x'          => array(
				'slug'      => 'x',
				'label'     => 'X (Twitter)',
				'color'     => '#0F1419',
				'share_url' => 'https://twitter.com/intent/tweet?url={url}&text={title}{via}',
				'is_action' => false,
				'svg'       => '<path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/>',
			),
			'whatsapp'   => array(
				'slug'      => 'whatsapp',
				'label'     => 'WhatsApp',
				'color'     => '#25D366',
				'share_url' => 'https://api.whatsapp.com/send?text={title}%20{url}',
				'is_action' => false,
				'svg'       => '<path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91 0-5.46-4.45-9.92-9.91-9.92zm5.79 14.01c-.24.68-1.41 1.3-1.95 1.38-.5.08-1.13.11-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.18-4.94-4.38-.14-.2-1.18-1.57-1.18-2.99 0-1.42.75-2.12 1.01-2.41.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.66.5.24.58.83 2.02.9 2.17.07.14.12.31.02.5-.1.2-.14.31-.29.48-.14.17-.31.38-.44.51-.14.14-.3.3-.13.58.17.29.75 1.24 1.62 2.01 1.11.99 2.05 1.3 2.34 1.44.29.14.46.12.63-.07.17-.19.72-.84.92-1.13.19-.29.39-.24.65-.14.27.1 1.69.8 1.98.94.29.14.48.22.55.34.07.12.07.69-.17 1.37z"/>',
			),
			'telegram'   => array(
				'slug'      => 'telegram',
				'label'     => 'Telegram',
				'color'     => '#229ED9',
				'share_url' => 'https://t.me/share/url?url={url}&text={title}',
				'is_action' => false,
				'svg'       => '<path d="M9.78 18.65l.28-4.23 7.68-6.92c.34-.31-.07-.46-.52-.19L7.74 13.3 3.64 12c-.88-.25-.89-.86.2-1.3l15.97-6.16c.73-.33 1.43.18 1.15 1.3l-2.72 12.81c-.19.91-.74 1.13-1.5.71L12.6 16.3l-1.99 1.93c-.23.23-.42.42-.83.42z"/>',
			),
			'linkedin'   => array(
				'slug'      => 'linkedin',
				'label'     => 'LinkedIn',
				'color'     => '#0A66C2',
				'share_url' => 'https://www.linkedin.com/sharing/share-offsite/?url={url}',
				'is_action' => false,
				'svg'       => '<path d="M19 3a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14m-.5 15.5v-5.3a3.26 3.26 0 0 0-3.26-3.26c-.85 0-1.84.52-2.28 1.3v-1.11h-2.79v8.37h2.79v-4.93c0-.77.62-1.4 1.39-1.4a1.4 1.4 0 0 1 1.4 1.4v4.93h2.75M6.88 8.56a1.68 1.68 0 0 0 1.68-1.68c0-.93-.75-1.69-1.68-1.69a1.69 1.69 0 0 0-1.69 1.69c0 .93.76 1.68 1.69 1.68m1.39 9.94v-8.37H5.5v8.37h2.77z"/>',
			),
			'pinterest'  => array(
				'slug'      => 'pinterest',
				'label'     => 'Pinterest',
				'color'     => '#E60023',
				'share_url' => 'https://pinterest.com/pin/create/button/?url={url}&media={image}&description={title}',
				'is_action' => false,
				'svg'       => '<path d="M12.017 2C6.486 2 2 6.486 2 12.017c0 4.242 2.636 7.868 6.357 9.327-.088-.792-.167-2.008.035-2.872.182-.78 1.175-4.979 1.175-4.979s-.3-.6-.3-1.486c0-1.392.807-2.431 1.812-2.431.854 0 1.267.641 1.267 1.41 0 .859-.547 2.144-.83 3.335-.236.998.5 1.812 1.483 1.812 1.78 0 3.149-1.877 3.149-4.585 0-2.397-1.723-4.073-4.183-4.073-2.85 0-4.522 2.138-4.522 4.347 0 .861.331 1.784.745 2.286a.3.3 0 0 1 .069.288c-.076.316-.244.998-.278 1.138-.044.183-.145.222-.335.134-1.249-.581-2.03-2.407-2.03-3.874 0-3.154 2.292-6.052 6.608-6.052 3.469 0 6.165 2.473 6.165 5.776 0 3.447-2.173 6.22-5.19 6.22-1.013 0-1.966-.527-2.292-1.148l-.623 2.378c-.226.869-.835 1.958-1.244 2.621.937.29 1.931.446 2.962.446 5.531 0 10.017-4.486 10.017-10.017C22.034 6.486 17.548 2 12.017 2z"/>',
			),
			'reddit'     => array(
				'slug'      => 'reddit',
				'label'     => 'Reddit',
				'color'     => '#FF4500',
				'share_url' => 'https://www.reddit.com/submit?url={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm5.8 11.33c.02.16.03.33.03.5 0 2.55-2.97 4.62-6.63 4.62-3.66 0-6.63-2.07-6.63-4.62 0-.17.01-.34.03-.5-.47-.29-.78-.81-.78-1.4 0-.91.74-1.65 1.65-1.65.44 0 .84.17 1.14.46 1.13-.78 2.67-1.28 4.38-1.33l.93-4.38a.35.35 0 0 1 .42-.27l3.08.66a1.15 1.15 0 1 1-.16.71l-2.74-.58-.82 3.89c1.69.06 3.21.56 4.33 1.33.3-.29.7-.46 1.14-.46.91 0 1.65.74 1.65 1.65 0 .59-.31 1.11-.78 1.4zM9.25 13a1.25 1.25 0 1 0 0 2.5 1.25 1.25 0 0 0 0-2.5zm5.5 0a1.25 1.25 0 1 0 0 2.5 1.25 1.25 0 0 0 0-2.5zm-5.26 3.63c.72.72 1.85.83 2.51.83s1.79-.11 2.51-.83a.35.35 0 0 0-.5-.5c-.52.52-1.45.62-2.01.62-.56 0-1.49-.1-2.01-.62a.35.35 0 0 0-.5.5z"/>',
			),
			'threads'    => array(
				'slug'      => 'threads',
				'label'     => 'Threads',
				'color'     => '#101010',
				'share_url' => 'https://www.threads.net/intent/post?text={title}%20{url}',
				'is_action' => false,
				'svg'       => '<path d="M12.186 24h-.007c-3.581-.024-6.334-1.205-8.184-3.509C2.35 18.44 1.5 15.586 1.472 12.01v-.017c.03-3.579.879-6.43 2.525-8.482C5.845 1.205 8.6.024 12.18 0h.014c2.746.02 5.043.725 6.826 2.098 1.677 1.29 2.858 3.13 3.509 5.467l-2.04.569c-1.104-3.96-3.898-5.984-8.304-6.015-2.91.022-5.11.936-6.54 2.717C4.307 6.504 3.616 8.914 3.589 12c.027 3.086.718 5.496 2.057 7.164 1.43 1.783 3.631 2.698 6.54 2.717 2.623-.02 4.358-.631 5.8-2.045 1.647-1.613 1.618-3.593 1.09-4.798-.31-.71-.873-1.3-1.634-1.75-.192 1.352-.622 2.446-1.284 3.272-.886 1.102-2.14 1.704-3.73 1.79-1.202.065-2.361-.218-3.259-.801-1.063-.689-1.685-1.74-1.752-2.964-.065-1.19.408-2.285 1.33-3.082.88-.76 2.119-1.207 3.583-1.291a13.853 13.853 0 0 1 3.02.142c-.126-.742-.375-1.332-.75-1.757-.513-.586-1.308-.883-2.359-.89h-.029c-.844 0-1.992.232-2.721 1.32L7.734 7.847c.98-1.454 2.568-2.256 4.478-2.256h.044c3.194.02 5.097 1.975 5.287 5.388.108.046.216.094.321.142 1.49.7 2.58 1.761 3.154 3.07.797 1.82.871 4.79-1.548 7.158-1.85 1.81-4.094 2.628-7.277 2.65zm1.003-11.69c-.242 0-.487.007-.739.021-1.836.103-2.98.946-2.916 2.143.067 1.256 1.452 1.839 2.784 1.767 1.224-.065 2.818-.543 3.086-3.71a10.5 10.5 0 0 0-2.215-.221z"/>',
			),
			'bluesky'    => array(
				'slug'      => 'bluesky',
				'label'     => 'Bluesky',
				'color'     => '#0085FF',
				'share_url' => 'https://bsky.app/intent/compose?text={title}%20{url}',
				'is_action' => false,
				'svg'       => '<path d="M5.202 3.857C7.954 5.922 10.913 10.11 12 12.358c1.087-2.248 4.046-6.436 6.798-8.501C20.783 2.366 24 1.213 24 4.883c0 .733-.42 6.156-.667 7.037-.856 3.061-3.978 3.842-6.755 3.37 4.854.826 6.089 3.562 3.422 6.299-5.065 5.196-7.28-1.304-7.847-2.97-.104-.305-.152-.448-.153-.327 0-.121-.05.022-.153.327-.568 1.666-2.782 8.166-7.847 2.97-2.667-2.737-1.432-5.473 3.422-6.3-2.777.473-5.899-.308-6.755-3.369C.42 11.039 0 5.616 0 4.883c0-3.67 3.217-2.517 5.202-1.026z"/>',
			),
			'mastodon'   => array(
				'slug'      => 'mastodon',
				'label'     => 'Mastodon',
				'color'     => '#6364FF',
				'share_url' => 'https://mastodonshare.com/?text={title}&url={url}',
				'is_action' => false,
				'svg'       => '<path d="M21.327 8.566c0-4.339-2.843-5.61-2.843-5.61-1.433-.658-3.894-.935-6.451-.956h-.063c-2.557.021-5.016.298-6.45.956 0 0-2.843 1.272-2.843 5.61 0 .993-.019 2.181.012 3.441.103 4.243.778 8.425 4.701 9.463 1.809.479 3.362.579 4.612.51 2.268-.126 3.541-.809 3.541-.809l-.075-1.646s-1.621.511-3.441.449c-1.804-.062-3.707-.194-3.999-2.409a4.523 4.523 0 0 1-.04-.621s1.77.432 4.014.535c1.372.063 2.658-.08 3.965-.236 2.506-.299 4.688-1.843 4.962-3.254.434-2.223.398-5.424.398-5.424zm-3.353 5.59h-2.081V9.057c0-1.075-.452-1.62-1.357-1.62-1 0-1.501.647-1.501 1.927v2.79h-2.069V9.364c0-1.28-.501-1.927-1.502-1.927-.905 0-1.357.545-1.357 1.62v5.099H6.026V8.903c0-1.074.273-1.927.823-2.558.566-.631 1.307-.955 2.228-.955 1.065 0 1.872.409 2.405 1.228l.518.869.519-.869c.533-.819 1.34-1.228 2.405-1.228.92 0 1.662.324 2.228.955.55.631.822 1.484.822 2.558v5.253z"/>',
			),
			'messenger'  => array(
				'slug'      => 'messenger',
				'label'     => 'Messenger',
				'color'     => '#00B2FF',
				'share_url' => 'fb-messenger://share/?link={url}',
				'is_action' => false,
				'svg'       => '<path d="M12 2C6.36 2 2 6.13 2 11.7c0 2.91 1.19 5.44 3.14 7.17.16.13.26.35.27.57l.05 1.78c.04.57.61.94 1.13.71l1.98-.87c.17-.08.36-.1.55-.06.91.25 1.87.38 2.88.38 5.64 0 10-4.13 10-9.7C22 6.13 17.64 2 12 2zm1.07 13.06l-2.54-2.71-4.96 2.71 5.46-5.8 2.61 2.71 4.89-2.71-5.46 5.8z"/>',
			),
			'pocket'     => array(
				'slug'      => 'pocket',
				'label'     => 'Pocket',
				'color'     => '#EF4056',
				'share_url' => 'https://getpocket.com/edit?url={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M4.07 3h15.86C21.07 3 22 3.93 22 5.07V11c0 5.52-4.48 10-10 10S2 16.52 2 11V5.07C2 3.93 2.93 3 4.07 3zm2.96 6.42a1.15 1.15 0 0 0-.02 1.63l4.18 4.11a1.15 1.15 0 0 0 1.62 0l4.18-4.11a1.15 1.15 0 1 0-1.61-1.64L12 12.73 8.62 9.41a1.15 1.15 0 0 0-1.59.01z"/>',
			),
			'tumblr'     => array(
				'slug'      => 'tumblr',
				'label'     => 'Tumblr',
				'color'     => '#35465C',
				'share_url' => 'https://www.tumblr.com/widgets/share/tool?canonicalUrl={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M14.563 24c-5.093 0-7.031-3.756-7.031-6.411V9.747H5.116V6.648c3.63-1.313 4.512-4.596 4.71-6.469C9.84.051 9.941 0 9.999 0h3.517v6.114h4.801v3.633h-4.82v7.47c.016 1.001.375 2.371 2.207 2.371h.09c.631-.02 1.486-.205 1.936-.419l1.156 3.425c-.436.636-2.4 1.374-4.323 1.406z"/>',
			),
			'email'      => array(
				'slug'      => 'email',
				'label'     => 'Email',
				'color'     => '#475569',
				'share_url' => 'mailto:?subject={title}&body={title}%20-%20{url}',
				'is_action' => true,
				'svg'       => '<path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>',
			),
			'copy'       => array(
				'slug'      => 'copy',
				'label'     => __( 'Copiar enlace', 'share2socialwp' ),
				'color'     => '#334155',
				'share_url' => '{url}',
				'is_action' => true,
				'svg'       => '<path d="M16 1H4c-1.1 0-2 .9-2 2v14h2V3h12V1zm3 4H8c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h11c1.1 0 2-.9 2-2V7c0-1.1-.9-2-2-2zm0 16H8V7h11v14z"/>',
			),
			'print'      => array(
				'slug'      => 'print',
				'label'     => __( 'Imprimir', 'share2socialwp' ),
				'color'     => '#64748B',
				'share_url' => '#s2swp-print',
				'is_action' => true,
				'svg'       => '<path d="M19 8H5c-1.66 0-3 1.34-3 3v6h4v4h12v-4h4v-6c0-1.66-1.34-3-3-3zm-3 11H8v-5h8v5zm3-7c-.55 0-1-.45-1-1s.45-1 1-1 1 .45 1 1-.45 1-1 1zm-1-9H6v4h12V3z"/>',
			),
			'pdf'        => array(
				'slug'      => 'pdf',
				'label'     => __( 'Exportar PDF', 'share2socialwp' ),
				'color'     => '#DC2626',
				'share_url' => '#s2swp-pdf',
				'is_action' => true,
				'svg'       => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8l-6-6zm-1 2l5 5h-5V4zM8.5 13h1.75c.97 0 1.75.78 1.75 1.75S11.22 16.5 10.25 16.5H9.5V18H8.5v-5zm1 2.5h.75a.75.75 0 0 0 0-1.5H9.5v1.5zm3.25-2.5h1.5c1.1 0 2 .9 2 2v1c0 1.1-.9 2-2 2h-1.5v-5zm1 4h.5a1 1 0 0 0 1-1v-1a1 1 0 0 0-1-1h-.5v3z"/>',
			),
			'sms'        => array(
				'slug'      => 'sms',
				'label'     => 'SMS',
				'color'     => '#16A34A',
				'share_url' => 'sms:?&body={title}%20{url}',
				'is_action' => true,
				'svg'       => '<path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zM9 11H7V9h2v2zm4 0h-2V9h2v2zm4 0h-2V9h2v2z"/>',
			),
			'gmail'      => array(
				'slug'      => 'gmail',
				'label'     => 'Gmail',
				'color'     => '#EA4335',
				'share_url' => 'https://mail.google.com/mail/?view=cm&fs=1&su={title}&body={url}',
				'is_action' => false,
				'svg'       => '<path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm-1.4 2L12 10.75 5.4 6h13.2zM4 18V7.85l8 5.75 8-5.75V18H4z"/>',
			),
			'outlook'    => array(
				'slug'      => 'outlook',
				'label'     => 'Outlook',
				'color'     => '#0078D4',
				'share_url' => 'https://outlook.live.com/mail/0/deeplink/compose?subject={title}&body={url}',
				'is_action' => false,
				'svg'       => '<path d="M21 5.5v13a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 18.5v-13A1.5 1.5 0 0 1 4.5 4h15A1.5 1.5 0 0 1 21 5.5zM12 13L4.5 7.5v11h15v-11L12 13z"/>',
			),
			'yahoomail'  => array(
				'slug'      => 'yahoomail',
				'label'     => 'Yahoo Mail',
				'color'     => '#6001D2',
				'share_url' => 'https://compose.mail.yahoo.com/?subject={title}&body={url}',
				'is_action' => false,
				'svg'       => '<path d="M3 5l6.5 9.2V20h5v-5.8L21 5h-4.4L12 11.7 7.4 5H3z"/>',
			),
			'flipboard'  => array(
				'slug'      => 'flipboard',
				'label'     => 'Flipboard',
				'color'     => '#E12828',
				'share_url' => 'https://share.flipboard.com/bookmarklet/popout?v=2&title={title}&url={url}',
				'is_action' => false,
				'svg'       => '<path d="M3 3h18v18H3V3zm4 4v10h3.5v-3.5H14V10h-3.5V7H7zm7 0v3h3.5V7H14z"/>',
			),
			'buffer'     => array(
				'slug'      => 'buffer',
				'label'     => 'Buffer',
				'color'     => '#231F20',
				'share_url' => 'https://buffer.com/add?text={title}&url={url}',
				'is_action' => false,
				'svg'       => '<path d="M12 2L2 7l10 5 10-5-10-5zm0 12.6L4.2 10.7 2 11.8l10 5 10-5-2.2-1.1L12 14.6zm0 4.4l-7.8-3.9L2 16.2l10 5 10-5-2.2-1.1L12 19z"/>',
			),
			'hackernews' => array(
				'slug'      => 'hackernews',
				'label'     => 'Hacker News',
				'color'     => '#FF6600',
				'share_url' => 'https://news.ycombinator.com/submitlink?u={url}&t={title}',
				'is_action' => false,
				'svg'       => '<path d="M3 3h18v18H3V3zm8.2 10.2V18h1.6v-4.8L16.5 6h-1.9L12 11.2 9.4 6H7.5l3.7 7.2z"/>',
			),
			'mix'        => array(
				'slug'      => 'mix',
				'label'     => 'Mix',
				'color'     => '#FF8126',
				'share_url' => 'https://mix.com/add?url={url}',
				'is_action' => false,
				'svg'       => '<path d="M3 4v16h3.5V9.5c0-1.1.9-2 2-2s2 .9 2 2V16H14v-4.5c0-1.1.9-2 2-2s2 .9 2 2V13h3V4H3z"/>',
			),
			'evernote'   => array(
				'slug'      => 'evernote',
				'label'     => 'Evernote',
				'color'     => '#00A82D',
				'share_url' => 'https://www.evernote.com/clip.action?url={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M18.5 6.5c-.4-1.5-1.5-2.2-3.2-2.4-1.1-.1-2.5-.1-3.3-.1-.4 0-.7.1-1 .3-.2-.8-1-1.3-2-1.3H6.5C5.1 3 4 4.1 4 5.5v7.8c0 1.4 1.1 2.5 2.5 2.5H9c.8 0 1.5.7 1.5 1.5V19c0 1.1.9 2 2 2h3c1.9 0 3.5-1.6 3.5-3.5v-8c0-1-.2-2-.5-3z"/>',
			),
			'xing'       => array(
				'slug'      => 'xing',
				'label'     => 'Xing',
				'color'     => '#006567',
				'share_url' => 'https://www.xing.com/spi/shares/new?url={url}',
				'is_action' => false,
				'svg'       => '<path d="M18.188 2c-.517 0-.741.325-.927.66 0 0-7.455 13.224-7.702 13.657.015.024 4.919 9.023 4.919 9.023.17.308.436.66.967.66h3.454c.211 0 .375-.078.463-.22.089-.151.089-.346-.009-.536l-4.879-8.916c-.004-.006-.004-.016 0-.022L22.139 2.75c.098-.191.098-.386.01-.536-.089-.142-.252-.214-.464-.214h-3.497zM3.648 6.74c-.211 0-.385.074-.473.216-.09.149-.078.339.02.531l2.34 4.05c.004.01.004.016 0 .021L1.86 18.051c-.099.188-.099.381 0 .529.085.142.239.234.45.234h3.461c.518 0 .766-.348.945-.667l3.734-6.609-2.378-4.155c-.172-.315-.434-.643-.96-.643H3.648z"/>',
			),
			'vk'         => array(
				'slug'      => 'vk',
				'label'     => 'VK',
				'color'     => '#0077FF',
				'share_url' => 'https://vk.com/share.php?url={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M12.785 16.241s.288-.032.436-.194c.136-.148.132-.427.132-.427s-.02-1.304.576-1.496c.588-.19 1.341 1.26 2.14 1.818.605.422 1.064.33 1.064.33l2.137-.03s1.117-.071.587-.964c-.043-.073-.308-.661-1.588-1.87-1.34-1.264-1.16-1.059.453-3.246.983-1.332 1.376-2.145 1.253-2.493-.117-.332-.84-.244-.84-.244l-2.406.015s-.178-.025-.31.056c-.13.079-.212.262-.212.262s-.382 1.03-.89 1.907c-1.07 1.85-1.499 1.948-1.674 1.833-.407-.267-.305-1.075-.305-1.648 0-1.793.267-2.54-.521-2.733-.262-.065-.454-.107-1.123-.114-.858-.009-1.585.003-1.996.208-.274.136-.485.44-.356.457.159.022.519.099.71.363.246.341.237 1.107.237 1.107s.142 2.11-.33 2.371c-.325.18-.77-.187-1.725-1.865-.489-.859-.859-1.81-.859-1.81s-.07-.176-.198-.272c-.154-.115-.37-.151-.37-.151l-2.286.015s-.343.01-.469.161c-.112.135-.009.414-.009.414s1.79 4.258 3.817 6.404c1.858 1.967 3.968 1.838 3.968 1.838h.956z"/>',
			),
			'line'       => array(
				'slug'      => 'line',
				'label'     => 'LINE',
				'color'     => '#06C755',
				'share_url' => 'https://social-plugins.line.me/lineit/share?url={url}',
				'is_action' => false,
				'svg'       => '<path d="M12 2C6.48 2 2 5.65 2 10.15c0 4.03 3.57 7.41 8.39 8.05.33.07.77.22.88.5.1.26.07.66.03.92l-.14.86c-.04.26-.2 1.01.88.55 1.08-.46 5.83-3.43 7.95-5.88C21.38 13.62 22 11.98 22 10.15 22 5.65 17.52 2 12 2z"/>',
			),
			'viber'      => array(
				'slug'      => 'viber',
				'label'     => 'Viber',
				'color'     => '#7360F2',
				'share_url' => 'viber://forward?text={title}%20{url}',
				'is_action' => false,
				'svg'       => '<path d="M12 2C6.5 2 2.5 5.7 2.5 11.1c0 2.7 1.1 5.1 2.9 6.8V22l3.7-2c.9.2 1.9.3 2.9.3 5.5 0 9.5-3.7 9.5-9.2S17.5 2 12 2zm4.2 12.6c-.4.9-1.4 1.5-2.3 1.4-2.5-.3-5.9-3.6-6.2-6.2-.1-.9.5-1.9 1.4-2.3.5-.2 1 0 1.3.4l1 1.4c.3.4.2 1-.2 1.3l-.5.4c.4.9 1.3 1.8 2.2 2.2l.4-.5c.3-.4.9-.5 1.3-.2l1.4 1c.4.3.6.8.2 1.1z"/>',
			),
			'skype'      => array(
				'slug'      => 'skype',
				'label'     => 'Skype',
				'color'     => '#00AFF0',
				'share_url' => 'https://web.skype.com/share?url={url}&text={title}',
				'is_action' => false,
				'svg'       => '<path d="M21.03 13.72a9.2 9.2 0 0 0 .17-1.72 9.2 9.2 0 0 0-9.2-9.2c-.6 0-1.17.06-1.72.17A5.4 5.4 0 0 0 2.97 10.28c-.11.55-.17 1.12-.17 1.72a9.2 9.2 0 0 0 9.2 9.2c.6 0 1.17-.06 1.72-.17a5.4 5.4 0 0 0 7.31-7.31zM12.2 17c-2.85 0-4.35-1.44-4.35-2.75 0-.62.45-1.08 1.09-1.08.93 0 1.19.9 1.74 1.35.43.35.98.53 1.56.53 1.04 0 1.73-.47 1.73-1.17 0-.7-.54-1-1.92-1.33l-1.1-.26c-1.8-.43-2.95-1.26-2.95-2.78 0-1.73 1.57-2.86 3.92-2.86 2.5 0 3.9 1.2 3.9 2.4 0 .62-.46 1.05-1.05 1.05-.83 0-1.13-.77-1.65-1.14-.38-.28-.86-.42-1.36-.42-.94 0-1.57.41-1.57 1.03 0 .64.51.92 1.78 1.22l1.15.28c2.04.48 3.15 1.36 3.15 2.93 0 1.88-1.58 3.1-4.07 3.1z"/>',
			),
			'weibo'      => array(
				'slug'      => 'weibo',
				'label'     => 'Weibo',
				'color'     => '#E6162D',
				'share_url' => 'https://service.weibo.com/share/share.php?url={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M10.1 19.6c-4.5 0-8.1-2.5-8.1-5.6 0-1.8 1.1-3.8 3.1-5.6 2.5-2.2 5.4-3.2 6.5-2.1.5.5.4 1.4-.1 2.4 2.1-.9 4.2-.8 4.9.3.4.6.3 1.4-.2 2.2 1.7.6 2.8 1.7 2.8 3.1 0 3-3.9 5.3-8.9 5.3zm.3-8.3c-2.6.2-4.6 1.7-4.4 3.4.2 1.7 2.5 2.8 5.1 2.6 2.6-.2 4.6-1.7 4.4-3.4-.2-1.7-2.5-2.8-5.1-2.6z"/>',
			),
			'blogger'    => array(
				'slug'      => 'blogger',
				'label'     => 'Blogger',
				'color'     => '#F57D00',
				'share_url' => 'https://www.blogger.com/blog-this.g?u={url}&n={title}',
				'is_action' => false,
				'svg'       => '<path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm-2 12.5A2.5 2.5 0 0 1 14.5 18h-5A2.5 2.5 0 0 1 7 15.5v-7A2.5 2.5 0 0 1 9.5 6h3.5a2.5 2.5 0 0 1 2.5 2.5v1c0 .28.22.5.5.5h.5a.5.5 0 0 1 .5.5v5z"/>',
			),
			'wordpress'  => array(
				'slug'      => 'wordpress',
				'label'     => 'WordPress',
				'color'     => '#21759B',
				'share_url' => 'https://wordpress.com/press-this.php?u={url}&t={title}',
				'is_action' => false,
				'svg'       => '<path d="M12 2C6.49 2 2 6.49 2 12s4.49 10 10 10 10-4.49 10-10S17.51 2 12 2zM3.6 12c0-1.22.27-2.38.74-3.42l4.08 11.18A8.4 8.4 0 0 1 3.6 12zm8.4 8.4c-.82 0-1.62-.12-2.38-.34l2.53-7.35 2.59 7.1c-.85.38-1.78.59-2.74.59zm1.15-12.34c.51-.03.97-.08.97-.08.46-.05.4-.72-.06-.69 0 0-1.37.11-2.26.11-.83 0-2.23-.11-2.23-.11-.46-.03-.51.67-.05.69 0 0 .43.05.89.08l1.32 3.62-1.85 5.56-3.08-9.18c.51-.03.97-.08.97-.08.46-.05.4-.72-.06-.69 0 0-1.37.11-2.26.11-.16 0-.35 0-.54-.01A8.4 8.4 0 0 1 12 3.6c2.19 0 4.18.84 5.68 2.21-.04 0-.07-.01-.11-.01-.83 0-1.42.72-1.42 1.5 0 .7.4 1.29.83 1.99.32.57.7 1.29.7 2.34 0 .73-.28 1.57-.65 2.75l-.85 2.84-3.03-9.16zm4.09 10.67l2.56-7.41c.48-1.2.64-2.16.64-3.02 0-.31-.02-.6-.06-.86A8.38 8.38 0 0 1 20.4 12c0 3.09-1.67 5.79-4.16 7.23z"/>',
			),
			'digg'       => array(
				'slug'      => 'digg',
				'label'     => 'Digg',
				'color'     => '#000000',
				'share_url' => 'https://digg.com/submit?url={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M5.5 7v3H2v7h5.5V7h-2zm0 8H4v-3h1.5v3zM9 10v7h2v-7H9zm0-3v2h2V7H9zm3.5 3v7h3.5v1.5h-3.5V20H18v-10h-5.5zm3.5 5h-1.5v-3H16v3zm3.5-5v7h2v-7h-2z"/>',
			),
			'instapaper' => array(
				'slug'      => 'instapaper',
				'label'     => 'Instapaper',
				'color'     => '#1F1F1F',
				'share_url' => 'https://www.instapaper.com/edit?url={url}&title={title}',
				'is_action' => false,
				'svg'       => '<path d="M9 4h6v1.5c-1.1.1-1.5.5-1.5 1.7v9.6c0 1.2.4 1.6 1.5 1.7V20H9v-1.5c1.1-.1 1.5-.5 1.5-1.7V7.2c0-1.2-.4-1.6-1.5-1.7V4z"/>',
			),
			'trello'     => array(
				'slug'      => 'trello',
				'label'     => 'Trello',
				'color'     => '#0079BF',
				'share_url' => 'https://trello.com/add-card?mode=popup&url={url}&name={title}',
				'is_action' => false,
				'svg'       => '<path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm-8.5 14h-4V6h4v11zm7-4h-4V6h4v7z"/>',
			),
			'teams'      => array(
				'slug'      => 'teams',
				'label'     => 'MS Teams',
				'color'     => '#6264A7',
				'share_url' => 'https://teams.microsoft.com/share?href={url}&msgText={title}',
				'is_action' => false,
				'svg'       => '<path d="M15 7a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5zm4.5 1.5h-4v7.5a3.5 3.5 0 0 1-3.5 3.5h-1v1a1.5 1.5 0 0 0 1.5 1.5h6A2.5 2.5 0 0 0 21 19.5V10a1.5 1.5 0 0 0-1.5-1.5zM3 7.5A1.5 1.5 0 0 1 4.5 6h8A1.5 1.5 0 0 1 14 7.5v8A1.5 1.5 0 0 1 12.5 17h-8A1.5 1.5 0 0 1 3 15.5v-8zm3.5 2.5H8v5h1.5v-5H11V8.5H6.5V10z"/>',
			),
			'slack'      => array(
				'slug'      => 'slack',
				'label'     => 'Slack',
				'color'     => '#4A154B',
				'share_url' => 'https://slack.com/intl/en-us/',
				'is_action' => false,
				'svg'       => '<path d="M6 15a2 2 0 1 1-2-2h2v2zm1 0a2 2 0 1 1 4 0v5a2 2 0 1 1-4 0v-5zM9 6a2 2 0 1 1 2-2v2H9zm0 1a2 2 0 1 1 0 4H4a2 2 0 1 1 0-4h5zm9 2a2 2 0 1 1 2 2h-2V9zm-1 0a2 2 0 1 1-4 0V4a2 2 0 1 1 4 0v5zm-2 9a2 2 0 1 1-2 2v-2h2zm0-1a2 2 0 1 1 0-4h5a2 2 0 1 1 0 4h-5z"/>',
			),
			'substack'   => array(
				'slug'      => 'substack',
				'label'     => 'Substack',
				'color'     => '#FF6719',
				'share_url' => 'https://substack.com/notes/post?message={title}%20{url}',
				'is_action' => false,
				'svg'       => '<path d="M4 3h16v2.5H4V3zm0 4.5h16V10H4V7.5zM4 12h16v9l-8-4.5L4 21v-9z"/>',
			),
			'signal'     => array(
				'slug'      => 'signal',
				'label'     => 'Signal',
				'color'     => '#3A76F0',
				'share_url' => 'https://signal.me/#p/?text={title}%20{url}',
				'is_action' => false,
				'svg'       => '<path d="M12 3a9 9 0 0 0-7.79 13.5L3 21l4.5-1.21A9 9 0 1 0 12 3z"/>',
			),
			'nextdoor'   => array(
				'slug'      => 'nextdoor',
				'label'     => 'Nextdoor',
				'color'     => '#00B246',
				'share_url' => 'https://nextdoor.com/sharekit/?source=share2socialwp&body={title}%20{url}',
				'is_action' => false,
				'svg'       => '<path d="M12 3L2 10.5h3V20h5v-5.5h4V20h5v-9.5h3L12 3z"/>',
			),
			'web_share'  => array(
				'slug'      => 'web_share',
				'label'     => __( 'Compartir', 'share2socialwp' ),
				'color'     => '#0EA5E9',
				'share_url' => '{url}',
				'is_action' => true,
				'svg'       => '<path d="M18 16.08c-.76 0-1.44.3-1.96.77L8.91 12.7c.05-.23.09-.46.09-.7s-.04-.47-.09-.7l7.05-4.11c.54.5 1.25.81 2.04.81 1.66 0 3-1.34 3-3s-1.34-3-3-3-3 1.34-3 3c0 .24.04.47.09.7L8.04 9.81C7.5 9.31 6.79 9 6 9c-1.66 0-3 1.34-3 3s1.34 3 3 3c.79 0 1.5-.31 2.04-.81l7.12 4.16c-.05.21-.08.43-.08.65 0 1.61 1.31 2.92 2.92 2.92s2.92-1.31 2.92-2.92-1.31-2.92-2.92-2.92z"/>',
			),
		);

		/**
		 * Filter the registered social networks dictionary.
		 *
		 * @param array<string, array<string, mixed>> $definitions Network definitions.
		 */
		self::$definitions = (array) apply_filters( 's2swp_networks', self::$definitions );

		return self::$definitions;
	}

	/**
	 * Get a single network definition by slug.
	 *
	 * @param string $slug Network slug.
	 * @return array<string, mixed>|null
	 */
	public static function get( string $slug ): ?array {
		$all  = self::all();
		$slug = Security::sanitize_network_slug( $slug );
		return $all[ $slug ] ?? null;
	}

	/**
	 * Render an inline SVG icon for a network slug.
	 *
	 * @param string $slug Network slug.
	 * @return string Safe inline SVG markup.
	 */
	public static function get_svg( string $slug ): string {
		$network = self::get( $slug );
		if ( null === $network || empty( $network['svg'] ) ) {
			return '';
		}

		return '<svg class="s2swp-icon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false">'
			. $network['svg']
			. '</svg>';
	}

	/**
	 * Return the plus (+) SVG icon used by the "More networks" button.
	 *
	 * @return string
	 */
	public static function get_more_svg(): string {
		return '<svg class="s2swp-icon" viewBox="0 0 24 24" width="18" height="18" fill="currentColor" aria-hidden="true" focusable="false">'
			. '<path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>'
			. '</svg>';
	}

	/**
	 * Build the properly encoded share URL for a network and post context.
	 *
	 * @param string               $slug    Network slug.
	 * @param array<string,string> $context Keys: url, title, text, image.
	 * @return string
	 */
	public static function build_share_url( string $slug, array $context ): string {
		$network = self::get( $slug );
		if ( null === $network ) {
			return '';
		}

		$url   = (string) ( $context['url'] ?? '' );
		$title = (string) ( $context['title'] ?? '' );
		$text  = (string) ( $context['text'] ?? $title );
		$image = (string) ( $context['image'] ?? '' );

		if ( 'copy' === $slug || 'web_share' === $slug ) {
			return esc_url_raw( $url );
		}

		if ( 'print' === $slug ) {
			return '#s2swp-print';
		}

		if ( 'pdf' === $slug ) {
			return '#s2swp-pdf';
		}

		$via_handle = (string) Options::get( 'twitter_handle', '' );
		$via_param  = '' !== $via_handle ? '&via=' . rawurlencode( $via_handle ) : '';

		$replacements = array(
			'{url}'   => rawurlencode( $url ),
			'{title}' => rawurlencode( html_entity_decode( $title, ENT_QUOTES, 'UTF-8' ) ),
			'{text}'  => rawurlencode( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ) ),
			'{image}' => rawurlencode( $image ),
			'{via}'   => $via_param,
		);

		return strtr( (string) $network['share_url'], $replacements );
	}
}
