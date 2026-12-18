<?php

/**
 * RequestDesk API Class
 *
 * Handles all REST API endpoints for RequestDesk WordPress Connector
 */
class RequestDesk_API {

    /**
     * REST API namespace for all endpoints
     */
    private $namespace = 'requestdesk/v1';

    /**
     * Hosts whose <iframe> players survive a Connector publish.
     *
     * wp_kses_post() strips every iframe, and because Connector requests run
     * with no logged-in user WordPress strips them AGAIN on save (kses_init
     * adds wp_filter_post_kses when the user lacks unfiltered_html). That is
     * why audio-only Talk Commerce episode posts shipped with no Transistor
     * player (Brent, 2026-09-18). Only these hosts are allowed; any other
     * iframe is removed before kses runs.
     */
    private static $embed_hosts = array(
        'share.transistor.fm',        // hardcode-ok: public podcast player host, filterable via requestdesk_embed_hosts
        'www.youtube.com',            // hardcode-ok: public video player host, filterable via requestdesk_embed_hosts
        'youtube.com',                // hardcode-ok: public video player host, filterable via requestdesk_embed_hosts
        'www.youtube-nocookie.com',   // hardcode-ok: public video player host, filterable via requestdesk_embed_hosts
        'player.vimeo.com',           // hardcode-ok: public video player host, filterable via requestdesk_embed_hosts
    );

    /**
     * wp_kses_allowed_html filter: allow <iframe> in the 'post' context while a
     * Connector publish is running. Added and removed around publish_content.
     */
    public static function allow_embed_iframes($tags, $context) {
        if ($context === 'post') {
            $tags['iframe'] = array(
                'src' => true, 'width' => true, 'height' => true, 'title' => true,
                'frameborder' => true, 'scrolling' => true, 'seamless' => true,
                'loading' => true, 'allow' => true, 'allowfullscreen' => true,
                'style' => true, 'referrerpolicy' => true,
            );
        }
        return $tags;
    }

    /**
     * Remove any iframe whose src host is not in $embed_hosts.
     */
    private static function strip_foreign_iframes($html) {
        // Match the opening tag alone. An iframe with no closing tag used to slip
        // past the host check and reach kses, which keeps any src. Content between
        // a removed pair is the iframe's fallback text and stays as plain text.
        return preg_replace_callback('#<iframe\b[^>]*>#is', function ($m) {
            if (!preg_match('#\bsrc\s*=\s*["\']([^"\']+)["\']#i', $m[0], $src)) {
                return '';
            }
            $host = strtolower((string) wp_parse_url($src[1], PHP_URL_HOST));
            $hosts = (array) apply_filters('requestdesk_embed_hosts', self::$embed_hosts);
            return in_array($host, $hosts, true) ? $m[0] : '';
        }, $html);
    }

    /**
     * Register REST API routes
     */
    public function register_routes() {
        // Test connection endpoint
        register_rest_route($this->namespace, '/test-connection', array(
            'methods' => 'GET',
            'callback' => array($this, 'test_connection'),
            'permission_callback' => array($this, 'verify_api_key')
        ));

        // Backward compatibility: old test endpoint
        register_rest_route($this->namespace, '/test', array(
            'methods' => 'GET',
            'callback' => array($this, 'test_connection'),
            'permission_callback' => array($this, 'verify_api_key')
        ));

        // Pull posts endpoint
        register_rest_route($this->namespace, '/pull-posts', array(
            'methods' => 'GET',
            'callback' => array($this, 'pull_posts_for_knowledge'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'per_page' => array(
                    'required' => false,
                    'type' => 'integer',
                    'default' => 50,
                    'minimum' => 1,
                    'maximum' => 100
                ),
                'offset' => array(
                    'required' => false,
                    'type' => 'integer',
                    'default' => 0,
                    'minimum' => 0
                ),
                'modified_since' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'ISO date to get posts modified since (for incremental sync)'
                ),
                'include_content' => array(
                    'required' => false,
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Include full post content'
                ),
                'ids' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Comma-separated post IDs. Returns exactly those posts (up to 100), ignoring offset and modified_since. Used by the RequestDesk sync to re-fetch posts its collection is missing.'
                ),
                'ids_only' => array(
                    'required' => false,
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Return only id, published_date and modified_date per post. Cheap enough to list every published post in a few calls, so the caller can diff the site against its collection.'
                )
            )
        ));

        // Pull pages endpoint (NEW for v1.3.0)
        register_rest_route($this->namespace, '/pull-pages', array(
            'methods' => 'GET',
            'callback' => array($this, 'pull_pages_for_knowledge'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'per_page' => array(
                    'required' => false,
                    'type' => 'integer',
                    'default' => 50,
                    'minimum' => 1,
                    'maximum' => 100
                ),
                'offset' => array(
                    'required' => false,
                    'type' => 'integer',
                    'default' => 0,
                    'minimum' => 0
                ),
                'modified_since' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'ISO date to get pages modified since (for incremental sync)'
                ),
                'include_content' => array(
                    'required' => false,
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Include full page content'
                )
            )
        ));

        // Publish content endpoint
        register_rest_route($this->namespace, '/publish', array(
            'methods' => 'POST',
            'callback' => array($this, 'publish_content'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'title' => array(
                    'required' => true,
                    'type' => 'string'
                ),
                'content' => array(
                    'required' => false,
                    'type' => 'string'
                ),
                'status' => array(
                    'required' => false,
                    'type' => 'string',
                    'default' => 'draft',
                    'enum' => array('draft', 'publish', 'private', 'pending', 'future')
                ),
                'ticket_id' => array(
                    'required' => false,
                    'type' => 'string'
                ),
                'agent_id' => array(
                    'required' => false,
                    'type' => 'string'
                ),
                'featured_image' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'URL of the featured image to set for the post'
                ),
                'excerpt' => array(
                    'required' => false,
                    'type' => 'string'
                ),
                'categories' => array(
                    'required' => false,
                    'type' => 'array'
                ),
                'tags' => array(
                    'required' => false,
                    'type' => 'array'
                ),
                'post_id' => array(
                    'required' => false,
                    'type' => array('string', 'integer'),
                    'description' => 'Post ID to update (if provided, updates existing post instead of creating new one)'
                ),
                'author' => array(
                    'required' => false,
                    'type' => 'integer',
                    'description' => 'WordPress user ID to set as the post author'
                ),
                'post_date' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Original publication date (Y-m-d H:i:s or ISO 8601). Accepted aliases: date, date_gmt.'
                ),
                'date' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Alias for post_date'
                ),
                'date_gmt' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Alias for post_date (interpreted as the publish date in any timezone)'
                ),
                'slug' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'URL slug to assign to the post'
                ),
                // Headless sites (2.65.0). See RequestDesk_Headless_Sites and
                // GET /headless/sites for the types and fields an install has.
                'post_type' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'post (default) or a headless-site type slug'
                ),
                'fields' => array(
                    'required' => false,
                    'type' => 'object',
                    'description' => 'Custom field values for a headless-site type, keyed by field key'
                ),
                'authors' => array(
                    'required' => false,
                    'type' => 'array',
                    'description' => 'Author names for a headless site with an author type'
                ),
                // SEO meta. Stored in the _requestdesk_* namespace, which
                // RequestDesk_Yoast_Meta makes win over Yoast on a rendered
                // site and get_seo_data() serves to the headless front end.
                // Unregistered args are stripped by the REST controller, which
                // is why callers sending these before 2.49.0 got a silent
                // success and no stored value.
                'meta_title' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'SEO title. Accepted alias: seo_title.'
                ),
                'seo_title' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Alias for meta_title'
                ),
                'meta_description' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'SEO meta description. Accepted alias: seo_description.'
                ),
                'seo_description' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Alias for meta_description'
                ),
                'focus_keyphrase' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Focus keyphrase for the post'
                )
            )
        ));

        // Create or update one event (rd_event) by slug. /publish only writes
        // regular posts and cannot set a post type or the event fields.
        register_rest_route($this->namespace, '/events', array(
            'methods' => 'POST',
            'callback' => array($this, 'upsert_event'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'slug' => array(
                    'required' => true,
                    'type' => 'string',
                    'description' => 'Event slug. An existing event with this slug is updated in place.'
                ),
                'title' => array(
                    'required' => true,
                    'type' => 'string'
                ),
                'content' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Page body (HTML). Omit to leave an existing body unchanged.'
                ),
                'status' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Omit to keep an existing event\'s status; a new event is created as draft.',
                    'enum' => array('draft', 'publish', 'pending', 'private')
                ),
                'meta' => array(
                    'required' => false,
                    'type' => 'object',
                    'description' => 'Event fields keyed as in RequestDesk_Event::fields(). Only keys sent are written.'
                ),
                'dry_run' => array(
                    'required' => false,
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Report what would change and save nothing.'
                )
            )
        ));

        // Create or update one glossary term (cc_glossary) by slug. Content
        // Cucumber only: answers 501 where the glossary module is not loaded.
        register_rest_route($this->namespace, '/glossary', array(
            'methods' => 'POST',
            'callback' => array($this, 'upsert_glossary'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'slug' => array('required' => true, 'type' => 'string',
                    'description' => 'Term slug. An existing term with this slug is updated in place.'),
                'title' => array('required' => true, 'type' => 'string'),
                'content' => array('required' => false, 'type' => 'string',
                    'description' => 'The definition (HTML). Omit to leave an existing definition unchanged.'),
                'excerpt' => array('required' => false, 'type' => 'string',
                    'description' => 'One-line definition shown on the glossary page.'),
                'topic' => array('required' => false, 'type' => 'string',
                    'description' => 'Topic name or slug. Created when missing. Replaces the term\'s topic.'),
                'status' => array('required' => false, 'type' => 'string',
                    'description' => 'Omit to keep an existing term\'s status; a new term is created as draft.',
                    'enum' => array('draft', 'publish', 'pending', 'private')),
                'meta' => array('required' => false, 'type' => 'object',
                    'description' => 'Fields keyed as in RequestDesk_Glossary::fields(). Only keys sent are written.'),
                'dry_run' => array('required' => false, 'type' => 'boolean', 'default' => false,
                    'description' => 'Report what would change and save nothing.')
            )
        ));

        // Pull categories endpoint
        register_rest_route($this->namespace, '/pull-categories', array(
            'methods' => 'GET',
            'callback' => array($this, 'pull_categories'),
            'permission_callback' => array($this, 'verify_api_key')
        ));

        // Pull tags endpoint
        register_rest_route($this->namespace, '/pull-tags', array(
            'methods' => 'GET',
            'callback' => array($this, 'pull_tags'),
            'permission_callback' => array($this, 'verify_api_key')
        ));

        // NEW: Dedicated endpoint for updating featured images only
        register_rest_route($this->namespace, '/update-featured-image', array(
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => array($this, 'update_featured_image'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'post_id' => array(
                    'required' => true,
                    'type' => array('string', 'integer'),
                    'description' => 'WordPress post ID to update'
                ),
                'featured_image_url' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Public URL of the featured image to set. Omit when sending image_base64.'
                ),
                'image_base64' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'The image file itself, base64 encoded (png, jpeg, webp or gif, up to 8 MB), for an image with no public URL.'
                ),
                'filename' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'File name for image_base64, e.g. the-running-event-header.png.'
                ),
                'alt' => array(
                    'required' => false,
                    'type' => 'string',
                    'description' => 'Alt text stored on the Media Library image.'
                ),
                'dry_run' => array(
                    'required' => false,
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Check the image and report what would happen; upload nothing.'
                )
            )
        ));

        // Post identity lookup — used by Promote-to-Live to safely confirm a
        // target post exists at a given ID (and read its slug/status) BEFORE
        // updating it. Lives in the requestdesk/v1 namespace on purpose: the
        // theme locks down public wp/v2 on production, but allows this
        // namespace, so this works headlessly where wp/v2 would 401.
        register_rest_route($this->namespace, '/post-identity/(?P<post_id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_post_identity'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'post_id' => array(
                    'required' => true,
                    'type' => 'integer'
                )
            )
        ));

        // Change only the author of one or more existing posts/pages. Unlike
        // /publish, this never rewrites title, content, status or categories,
        // never runs save_post hooks, and does not touch post_modified.
        register_rest_route($this->namespace, '/post-author', array(
            'methods' => 'POST',
            'callback' => array($this, 'set_post_author'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'post_id' => array('required' => false, 'type' => 'integer', 'description' => 'Post or page ID'),
                'post_ids' => array('required' => false, 'type' => 'array', 'items' => array('type' => 'integer'), 'description' => 'Several post or page IDs'),
                'author' => array('required' => true, 'type' => 'string', 'description' => 'User ID, login, email, or exact display name'),
                'dry_run' => array('required' => false, 'type' => 'boolean', 'default' => false),
            )
        ));

        // Create (or find) a byline user who can own posts. Never an admin or
        // editor: the role is limited to author or contributor so an API key
        // can add a writer but cannot hand out site control. An existing user
        // with the same email or login is returned unchanged, never modified.
        register_rest_route($this->namespace, '/author', array(
            'methods' => 'POST',
            'callback' => array($this, 'create_author'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'login' => array('required' => true, 'type' => 'string', 'description' => 'User login (username)'),
                'email' => array('required' => true, 'type' => 'string', 'description' => 'Email address'),
                'display_name' => array('required' => false, 'type' => 'string'),
                'first_name' => array('required' => false, 'type' => 'string'),
                'last_name' => array('required' => false, 'type' => 'string'),
                'role' => array('required' => false, 'type' => 'string', 'default' => 'author', 'enum' => array('author', 'contributor')),
                'dry_run' => array('required' => false, 'type' => 'boolean', 'default' => false),
            )
        ));

        // Set podcast episode guest (name, company, title) and duration on posts.
        // Writes only the _requestdesk_guest_* and _requestdesk_duration_seconds
        // meta keys that the headless API reads back. Main key only, like every
        // other write route here; the headless key stays read-only.
        register_rest_route($this->namespace, '/podcast-meta', array(
            'methods' => 'POST',
            'callback' => array($this, 'set_podcast_meta'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'episodes' => array(
                    'required' => true,
                    'type' => 'array',
                    'description' => 'List of {post_id, guest: {name, company, title}, duration_seconds, transistor_share_id}',
                    'items' => array('type' => 'object'),
                ),
                'dry_run' => array('required' => false, 'type' => 'boolean', 'default' => false),
            )
        ));

        // Set a post's SEO description (and optionally its SEO title) without
        // touching anything else. /publish with post_id can carry these, but it
        // runs wp_update_post, which needs the post's title, status and
        // categories passed back, bumps the modified date, and can assign the
        // default category to a post that has none. This writes post meta only.
        // On a Yoast site it writes Yoast's own fields as well, so the value is
        // right whichever plugin wins the head and in Yoast's editor box.
        register_rest_route($this->namespace, '/seo-meta/(?P<post_id>\d+)', array(
            'methods' => 'POST',
            'callback' => array($this, 'set_seo_meta'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'post_id' => array('required' => true, 'type' => 'integer'),
                'meta_description' => array('required' => false, 'type' => 'string'),
                'meta_title' => array('required' => false, 'type' => 'string'),
                'dry_run' => array('required' => false, 'type' => 'boolean', 'default' => false),
            )
        ));

        // Set one user's biographical info (the "description" user meta that
        // author archives, bylines and Person schema read). Writes that one
        // field only: no role, email, login or password change is possible
        // here. An empty bio is refused, so the route cannot clear one.
        register_rest_route($this->namespace, '/author-bio/(?P<user_id>\d+)', array(
            'methods' => 'POST',
            'callback' => array($this, 'set_author_bio'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'user_id' => array('required' => true, 'type' => 'integer'),
                'bio' => array('required' => true, 'type' => 'string', 'description' => 'Plain-text biographical info'),
                'dry_run' => array('required' => false, 'type' => 'boolean', 'default' => false),
            )
        ));

        // Set alt text on images inside one post/page without rewriting the
        // rest of its content. Updates the <img> HTML, the GenerateBlocks media
        // block attributes that mirror it, and an empty media-library alt.
        register_rest_route($this->namespace, '/image-alt', array(
            'methods' => 'POST',
            'callback' => array($this, 'set_image_alt'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'post_id' => array('required' => true, 'type' => 'integer'),
                'images' => array(
                    'required' => true,
                    'type' => 'array',
                    'description' => 'List of {src, alt}. alt "" marks an image decorative.',
                    'items' => array('type' => 'object'),
                ),
                'dry_run' => array('required' => false, 'type' => 'boolean', 'default' => false),
            )
        ));

        // Comment moderation: list, get, update, approve. Approving goes
        // through wp_set_comment_status(), which fires transition_comment_status
        // exactly like a wp-admin click -- RequestDesk_Comment_Link_Stripper
        // (if enabled) runs automatically as part of that call, same as any
        // other approval path. This endpoint does not special-case it.
        register_rest_route($this->namespace, '/comments', array(
            'methods' => 'GET',
            'callback' => array($this, 'list_comments'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'status' => array('required' => false, 'type' => 'string', 'default' => 'hold', 'description' => 'hold|approve|spam|trash|all'),
                'post_id' => array('required' => false, 'type' => 'integer'),
                'search' => array('required' => false, 'type' => 'string'),
                'per_page' => array('required' => false, 'type' => 'integer', 'default' => 20),
                'page' => array('required' => false, 'type' => 'integer', 'default' => 1),
            )
        ));

        register_rest_route($this->namespace, '/comments/(?P<id>\d+)', array(
            'methods' => 'GET',
            'callback' => array($this, 'get_comment'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array('id' => array('required' => true, 'type' => 'integer')),
        ));

        // Updates comment_content and/or comment_author/comment_author_url --
        // whichever params are actually passed. Built for a translation pass
        // (fetch content, translate, write it back) but general-purpose.
        // Runs through wp_update_comment(), so if the comment is ALREADY
        // approved and this call doesn't change comment_approved, the link
        // stripper's own hook does not re-fire (see its re-entrancy guard) --
        // this endpoint does not strip links itself. Approve after updating,
        // not before, if both are wanted on one comment.
        register_rest_route($this->namespace, '/comments/(?P<id>\d+)', array(
            'methods' => 'POST',
            'callback' => array($this, 'update_comment'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array(
                'id' => array('required' => true, 'type' => 'integer'),
                'content' => array('required' => false, 'type' => 'string'),
                'author' => array('required' => false, 'type' => 'string'),
                'author_url' => array('required' => false, 'type' => 'string'),
            ),
        ));

        register_rest_route($this->namespace, '/comments/(?P<id>\d+)/approve', array(
            'methods' => 'POST',
            'callback' => array($this, 'approve_comment'),
            'permission_callback' => array($this, 'verify_api_key'),
            'args' => array('id' => array('required' => true, 'type' => 'integer')),
        ));

    }

    /**
     * Return the identity of a post (existence, slug, status, link) so a remote
     * caller can verify it before pushing an update. API-key authed.
     */
    public function get_post_identity($request) {
        $post_id = (int) $request->get_param('post_id');
        $post = get_post($post_id);

        if (!$post || $post->post_type !== 'post') {
            return new WP_REST_Response(array(
                'exists' => false,
                'post_id' => $post_id,
            ), 200);
        }

        return new WP_REST_Response(array(
            'exists' => true,
            'post_id' => $post_id,
            'slug' => $post->post_name,
            'status' => $post->post_status,
            'title' => get_the_title($post),
            'link' => get_permalink($post),
        ), 200);
    }

    /**
     * Shape a WP_Comment (or comment ID) into the response format all four
     * comment endpoints share, including whatever
     * RequestDesk_Comment_Link_Stripper recorded about it, if anything.
     */
    private function format_comment_for_api($comment) {
        $comment = get_comment($comment);
        if (!$comment) {
            return null;
        }

        return array(
            'id' => (int) $comment->comment_ID,
            'post_id' => (int) $comment->comment_post_ID,
            'post_title' => get_the_title($comment->comment_post_ID),
            'status' => wp_get_comment_status($comment),
            'author' => $comment->comment_author,
            'author_email' => $comment->comment_author_email,
            'author_url' => $comment->comment_author_url,
            'author_ip' => $comment->comment_author_IP,
            'content' => $comment->comment_content,
            'date_gmt' => $comment->comment_date_gmt,
            'link' => get_comment_link($comment),
            'link_stripper' => array(
                'links_stripped_original' => get_comment_meta($comment->comment_ID, '_requestdesk_links_stripped_original', true) ?: null,
                'links_stripped_method' => get_comment_meta($comment->comment_ID, '_requestdesk_links_stripped_method', true) ?: null,
                'author_name_original' => get_comment_meta($comment->comment_ID, '_requestdesk_author_name_original', true) ?: null,
                'author_url_original' => get_comment_meta($comment->comment_ID, '_requestdesk_author_url_original', true) ?: null,
            ),
            // The IP Akismet recorded when the comment was submitted, which the
            // one-time IP repair restores from. null = no Akismet record.
            'akismet_submitted_ip' => $this->akismet_submitted_ip($comment->comment_ID),
        );
    }

    /**
     * GET /comments: list comments for moderation. Defaults to status=hold
     * (the pending queue); pass status=all for everything.
     */
    public function list_comments($request) {
        $status = (string) $request->get_param('status');
        $per_page = min(100, max(1, (int) $request->get_param('per_page')));

        $args = array(
            'number' => $per_page,
            'offset' => max(0, ((int) $request->get_param('page') - 1) * $per_page),
            'orderby' => 'comment_date_gmt',
            'order' => 'DESC',
        );

        if ($status !== 'all') {
            $args['status'] = $status;
        }
        $post_id = (int) $request->get_param('post_id');
        if ($post_id) {
            $args['post_id'] = $post_id;
        }
        $search = (string) $request->get_param('search');
        if ($search !== '') {
            $args['search'] = $search;
        }

        $comments = get_comments($args);

        return new WP_REST_Response(array(
            'success' => true,
            'count' => count($comments),
            'comments' => array_values(array_filter(array_map(array($this, 'format_comment_for_api'), $comments))),
            // What the one-time IP repair did on this site: null = not run yet.
            'ip_restore' => array(
                'v1' => get_option('requestdesk_comment_ip_restore', null),
                'v2' => get_option('requestdesk_comment_ip_restore_v2', null),
                'v3' => get_option(RequestDesk_Comment_Link_Stripper::IP_RESTORE_OPTION, null),
            ),
        ), 200);
    }

    /** Submitting IP from Akismet's akismet_as_submitted meta, or null. */
    private function akismet_submitted_ip($comment_id) {
        $submitted = get_comment_meta($comment_id, 'akismet_as_submitted', true);
        if (is_array($submitted) && !empty($submitted['comment_author_IP'])) {
            return (string) $submitted['comment_author_IP'];
        }
        return null;
    }

    /**
     * GET /comments/{id}
     */
    public function get_comment($request) {
        $formatted = $this->format_comment_for_api((int) $request->get_param('id'));
        if (!$formatted) {
            return new WP_Error('comment_not_found', 'No comment with that ID.', array('status' => 404));
        }

        return new WP_REST_Response(array('success' => true, 'comment' => $formatted), 200);
    }

    /**
     * POST /comments/{id}: update content and/or author fields. Only the
     * params actually passed are changed -- same "leave everything else
     * alone" convention as /post-author. This does NOT run the link
     * stripper itself; it only fires on a transition into approved. Update
     * BEFORE approving (e.g. to translate a comment) if both are wanted.
     */
    public function update_comment($request) {
        $id = (int) $request->get_param('id');
        $comment = get_comment($id);
        if (!$comment) {
            return new WP_Error('comment_not_found', 'No comment with that ID.', array('status' => 404));
        }

        $update = array('comment_ID' => $id);
        $changed_fields = array();

        if ($request->has_param('content')) {
            $update['comment_content'] = (string) $request->get_param('content');
            $changed_fields[] = 'content';
        }
        if ($request->has_param('author')) {
            $update['comment_author'] = (string) $request->get_param('author');
            $changed_fields[] = 'author';
        }
        if ($request->has_param('author_url')) {
            $update['comment_author_url'] = (string) $request->get_param('author_url');
            $changed_fields[] = 'author_url';
        }

        if (empty($changed_fields)) {
            return new WP_Error('nothing_to_update', 'Pass at least one of content, author, author_url.', array('status' => 400));
        }

        wp_update_comment($update);

        return new WP_REST_Response(array(
            'success' => true,
            'changed_fields' => $changed_fields,
            'comment' => $this->format_comment_for_api($id),
        ), 200);
    }

    /**
     * POST /comments/{id}/approve: wp_set_comment_status() to 'approve',
     * which fires transition_comment_status exactly like a wp-admin click
     * -- RequestDesk_Comment_Link_Stripper runs automatically if the site
     * has it enabled, same as any other approval path. The comment is read
     * back AFTER approval, not before, so the caller sees whatever the
     * stripper actually did rather than the pre-approval state -- the
     * response is proof, the request parameters are not.
     */
    public function approve_comment($request) {
        $id = (int) $request->get_param('id');
        $comment = get_comment($id);
        if (!$comment) {
            return new WP_Error('comment_not_found', 'No comment with that ID.', array('status' => 404));
        }

        $status_before = wp_get_comment_status($comment);
        $result = wp_set_comment_status($id, 'approve', true);

        if (is_wp_error($result)) {
            return $result;
        }
        if ($result === false) {
            return new WP_Error('approve_failed', 'wp_set_comment_status() returned false.', array('status' => 500));
        }

        return new WP_REST_Response(array(
            'success' => true,
            'status_before' => $status_before,
            'status_after' => wp_get_comment_status($id),
            'comment' => $this->format_comment_for_api($id),
        ), 200);
    }

    /**
     * Resolve a user from an ID, login, email or exact display name.
     */
    private function resolve_author($value) {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (ctype_digit($value)) {
            $user = get_userdata((int) $value);
            if ($user) {
                return $user;
            }
        }
        foreach (array('login', 'email', 'slug') as $field) {
            $user = get_user_by($field, $value);
            if ($user) {
                return $user;
            }
        }
        $matches = get_users(array('search' => $value, 'search_columns' => array('display_name'), 'number' => 2));
        $matches = array_values(array_filter($matches, function ($u) use ($value) {
            return strcasecmp($u->display_name, $value) === 0;
        }));
        return count($matches) === 1 ? $matches[0] : null;
    }

    /**
     * POST /post-author: set post_author only, verified by reading it back.
     */
    public function set_post_author($request) {
        global $wpdb;

        $ids = array();
        if ($request->get_param('post_id')) {
            $ids[] = (int) $request->get_param('post_id');
        }
        foreach ((array) $request->get_param('post_ids') as $id) {
            $ids[] = (int) $id;
        }
        $ids = array_values(array_unique(array_filter($ids)));
        if (empty($ids)) {
            return new WP_Error('missing_post', 'Pass post_id or post_ids.', array('status' => 400));
        }

        $author_param = (string) $request->get_param('author');
        $user = $this->resolve_author($author_param);
        if (!$user) {
            return new WP_Error('author_not_found', 'No single user matches author "' . $author_param . '".', array('status' => 404));
        }
        if (!user_can($user, 'edit_posts')) {
            return new WP_Error('author_cannot_write', 'User ' . $user->user_login . ' cannot author posts.', array('status' => 400));
        }

        $dry_run = (bool) $request->get_param('dry_run');
        $results = array();
        $failed = 0;
        foreach ($ids as $id) {
            $post = get_post($id);
            if (!$post || !in_array($post->post_type, requestdesk_content_post_types(), true)) {
                $results[] = array('post_id' => $id, 'ok' => false, 'error' => 'not a post or page');
                $failed++;
                continue;
            }
            $before = (int) $post->post_author;
            if (!$dry_run && $before !== (int) $user->ID) {
                $wpdb->update($wpdb->posts, array('post_author' => (int) $user->ID), array('ID' => $id), array('%d'), array('%d'));
                clean_post_cache($id);
            }
            $after = $dry_run ? $before : (int) get_post_field('post_author', $id, 'raw');
            $ok = $dry_run || $after === (int) $user->ID;
            // PublishPress Authors answers author archives and author queries from its
            // own `author` taxonomy, not post_author, so the byline term is set too.
            $byline_term = null;
            if ($ok && !$dry_run) {
                $byline = $this->set_byline_term($id, $user);
                if (is_wp_error($byline)) {
                    $ok = false;
                    $results[] = array('post_id' => $id, 'ok' => false, 'error' => $byline->get_error_message());
                    $failed++;
                    continue;
                }
                $byline_term = $byline;
            }
            if (!$ok) {
                $failed++;
            }
            $results[] = array(
                'post_id' => $id,
                'title' => get_the_title($id),
                'author_before' => $before,
                'author_after' => $after,
                'changed' => !$dry_run && $before !== $after,
                'byline_term' => $byline_term,
                'ok' => $ok,
            );
        }

        return new WP_REST_Response(array(
            'success' => $failed === 0,
            'dry_run' => $dry_run,
            'author' => array('id' => (int) $user->ID, 'login' => $user->user_login, 'display_name' => $user->display_name),
            'results' => $results,
        ), $failed === 0 ? 200 : 207);
    }

    /**
     * When PublishPress Authors is active, make the user's author term the post's only
     * byline and read it back. Returns the term slug, null when the plugin is not
     * active, or a WP_Error when the term cannot be found, made or set.
     */
    private function set_byline_term($post_id, $user) {
        if (!taxonomy_exists('author') || !class_exists('\\MultipleAuthors\\Classes\\Objects\\Author')) {
            return null;
        }
        $author = \MultipleAuthors\Classes\Objects\Author::get_by_user_id((int) $user->ID);
        if (!$author) {
            $author = \MultipleAuthors\Classes\Objects\Author::create_from_user((int) $user->ID);
        }
        if (!$author || is_wp_error($author) || empty($author->term_id)) {
            return new WP_Error('byline_term_missing', 'No PublishPress author term for user ' . $user->user_login . '.');
        }
        $set = wp_set_object_terms($post_id, array((int) $author->term_id), 'author', false);
        if (is_wp_error($set)) {
            return $set;
        }
        clean_post_cache($post_id);
        $now = wp_get_object_terms($post_id, 'author', array('fields' => 'ids'));
        if (is_wp_error($now) || array_map('intval', $now) !== array((int) $author->term_id)) {
            return new WP_Error('byline_term_not_set', 'Byline term did not stick on post ' . $post_id . '.');
        }
        return get_term((int) $author->term_id, 'author')->slug;
    }

    /**
     * POST /author: create a byline user (author or contributor), or return the
     * existing user with that email or login. Read back after the insert.
     */
    public function create_author($request) {
        $login = sanitize_user((string) $request->get_param('login'), true);
        $email = sanitize_email((string) $request->get_param('email'));
        $display = sanitize_text_field((string) $request->get_param('display_name'));
        $first = sanitize_text_field((string) $request->get_param('first_name'));
        $last = sanitize_text_field((string) $request->get_param('last_name'));
        $role = (string) $request->get_param('role');
        if ($role === '') {
            $role = 'author';
        }
        $dry_run = (bool) $request->get_param('dry_run');

        if ($login === '' || !is_email($email)) {
            return new WP_Error('invalid_author', 'A valid login and email are required.', array('status' => 400));
        }
        if (!in_array($role, array('author', 'contributor'), true)) {
            return new WP_Error('invalid_role', 'Role must be author or contributor.', array('status' => 400));
        }

        $describe = function ($u) {
            return array(
                'id' => (int) $u->ID,
                'login' => $u->user_login,
                'email' => $u->user_email,
                'display_name' => $u->display_name,
                'roles' => array_values($u->roles),
            );
        };

        $by_email = get_user_by('email', $email);
        $by_login = get_user_by('login', $login);
        if ($by_email && $by_login && (int) $by_email->ID !== (int) $by_login->ID) {
            return new WP_Error('author_conflict', "Email {$email} and login {$login} belong to two different users.", array('status' => 409));
        }
        $existing = $by_email ? $by_email : $by_login;
        if ($existing) {
            // Name fix for a byline user. Only when the email AND the login both
            // name this same user, and only for an author or contributor: the
            // first name, last name and display name change; email, login,
            // password and role never do. A user with no role at all counts too:
            // a former writer whose role was removed still has a byline on live
            // posts. Anyone else is left unchanged.
            $same_user = $by_email && $by_login && (int) $by_email->ID === (int) $by_login->ID;
            $roles = (array) $existing->roles;
            $is_byline = (empty($roles) || (bool) array_intersect(array('author', 'contributor'), $roles))
                && !array_intersect(array('administrator', 'editor'), $roles);
            $changes = array();
            if ($same_user && $is_byline) {
                if ($first !== '' && $first !== $existing->first_name) {
                    $changes['first_name'] = $first;
                }
                if ($last !== '' && $last !== $existing->last_name) {
                    $changes['last_name'] = $last;
                }
                if ($display !== '' && $display !== $existing->display_name) {
                    $changes['display_name'] = $display;
                    $changes['nickname'] = $display;
                }
            }
            if (empty($changes)) {
                return new WP_REST_Response(array(
                    'success' => true,
                    'created' => false,
                    'updated' => false,
                    'dry_run' => $dry_run,
                    'user' => $describe($existing),
                    'message' => 'User already exists; left unchanged.',
                ), 200);
            }
            $before = $describe($existing);
            if ($dry_run) {
                return new WP_REST_Response(array(
                    'success' => true,
                    'created' => false,
                    'updated' => false,
                    'dry_run' => true,
                    'user' => $before,
                    'would_update' => $changes,
                ), 200);
            }
            $result = wp_update_user(array_merge(array('ID' => (int) $existing->ID), $changes));
            if (is_wp_error($result)) {
                return new WP_Error('author_update_failed', $result->get_error_message(), array('status' => 500));
            }
            clean_user_cache((int) $existing->ID);
            $after_user = get_userdata((int) $existing->ID);
            foreach ($changes as $key => $value) {
                if ((string) $after_user->$key !== (string) $value) {
                    return new WP_Error('author_readback_failed', "User {$existing->ID} did not read back {$key}.", array('status' => 500));
                }
            }
            return new WP_REST_Response(array(
                'success' => true,
                'created' => false,
                'updated' => true,
                'dry_run' => false,
                'before' => $before,
                'user' => $describe($after_user),
            ), 200);
        }

        if ($display === '') {
            $display = trim($first . ' ' . $last);
        }
        if ($display === '') {
            $display = $login;
        }

        if ($dry_run) {
            return new WP_REST_Response(array(
                'success' => true,
                'created' => false,
                'dry_run' => true,
                'would_create' => array('login' => $login, 'email' => $email, 'display_name' => $display, 'role' => $role),
            ), 200);
        }

        $user_id = wp_insert_user(array(
            'user_login' => $login,
            'user_email' => $email,
            'user_pass' => wp_generate_password(32, true, true),
            'display_name' => $display,
            'nickname' => $display,
            'first_name' => $first,
            'last_name' => $last,
            'role' => $role,
        ));
        if (is_wp_error($user_id)) {
            return new WP_Error('author_create_failed', $user_id->get_error_message(), array('status' => 500));
        }

        $user = get_userdata($user_id);
        if (!$user || !in_array($role, (array) $user->roles, true)) {
            return new WP_Error('author_readback_failed', "User {$user_id} was inserted but did not read back with role {$role}.", array('status' => 500));
        }

        return new WP_REST_Response(array(
            'success' => true,
            'created' => true,
            'dry_run' => false,
            'user' => $describe($user),
        ), 201);
    }

    /**
     * Normalize an image URL for matching: no scheme, no query, no entities.
     */
    private function normalize_img_src($src) {
        $src = html_entity_decode(trim((string) $src), ENT_QUOTES);
        $src = preg_replace('#^https?:#i', '', $src);
        $src = strtok($src, '?#');
        // Site images match on path alone, so a caller can pass the production
        // URL and still match a staging copy whose host was search-replaced.
        $wp = strpos((string) $src, '/wp-content/');
        return $wp !== false ? substr($src, $wp) : $src;
    }

    /**
     * POST /podcast-meta: set guest and duration meta on posts, verified by reading
     * each value back. A field that is absent from an episode is left alone, and an
     * empty string clears it. Nothing else on the post is touched.
     */
    public function set_podcast_meta($request) {
        $episodes = (array) $request->get_param('episodes');
        if (empty($episodes)) {
            return new WP_Error('missing_episodes', 'Pass episodes: a list of {post_id, guest, duration_seconds}.', array('status' => 400));
        }

        $guest_keys = array(
            'name'    => '_requestdesk_guest_name',
            'company' => '_requestdesk_guest_company',
            'title'   => '_requestdesk_guest_title',
        );
        $dry_run = (bool) $request->get_param('dry_run');
        $results = array();
        $failed = 0;

        foreach ($episodes as $episode) {
            $id = isset($episode['post_id']) ? (int) $episode['post_id'] : 0;
            $post = $id ? get_post($id) : null;
            if (!$post || $post->post_type !== 'post') {
                $results[] = array('post_id' => $id, 'ok' => false, 'error' => 'not a post');
                $failed++;
                continue;
            }

            $wanted = array();
            if (isset($episode['guest']) && is_array($episode['guest'])) {
                foreach ($guest_keys as $field => $meta_key) {
                    if (array_key_exists($field, $episode['guest'])) {
                        $wanted[$meta_key] = sanitize_text_field((string) $episode['guest'][$field]);
                    }
                }
                // The guest's LinkedIn profile: a public profile url under the in/ path,
                // or an empty string to clear. Anything else fails this episode, nothing
                // is trimmed.
                if (array_key_exists('linkedin', $episode['guest'])) {
                    $li = (string) $episode['guest']['linkedin'];
                    $li_prefix = 'https://www.linkedin.com/in/'; // hardcode-ok: validates a profile url on LinkedIn, a public third-party site; not a Content Cucumber endpoint
                    $li_id = ($li !== '' && strpos($li, $li_prefix) === 0) ? rtrim(substr($li, strlen($li_prefix)), '/') : '';
                    if ($li !== '' && !preg_match('/^[A-Za-z0-9%_\-]+$/', $li_id)) {
                        $results[] = array('post_id' => $id, 'ok' => false, 'error' => 'guest.linkedin must be a LinkedIn public profile url (the in/<id> form)');
                        $failed++;
                        continue;
                    }
                    $wanted['_requestdesk_guest_linkedin'] = $li;
                }
            }
            if (isset($episode['duration_seconds'])) {
                $wanted['_requestdesk_duration_seconds'] = (string) max(0, (int) $episode['duration_seconds']);
            }
            // The RequestDesk episode this post belongs to: a 24-character hex id, or
            // an empty string to clear it. Anything else is refused, not trimmed.
            if (isset($episode['rd_episode_id'])) {
                $rd_id = (string) $episode['rd_episode_id'];
                if ($rd_id !== '' && !preg_match('/^[0-9a-f]{24}$/', $rd_id)) {
                    $results[] = array('post_id' => $id, 'ok' => false, 'error' => 'rd_episode_id must be 24 hex characters');
                    $failed++;
                    continue;
                }
                $wanted['_requestdesk_episode_id'] = $rd_id;
            }
            // The episode's player. The show left Simplecast, and Simplecast's player
            // page still answers 200 for an episode it deleted, so ~170 old posts
            // rendered a player that plays nothing (2026-11-25). Takes only a
            // Transistor share id and builds the embed here, so no caller can put
            // arbitrary HTML into the page. Writes the Podcaster plugin's
            // cmb_thst_audio_embed_code, which the headless API sends as audio_embed.
            if (isset($episode['transistor_share_id'])) {
                $share = (string) $episode['transistor_share_id'];
                if (!preg_match('/^[A-Za-z0-9]{6,16}$/', $share)) {
                    $results[] = array('post_id' => $id, 'ok' => false, 'error' => 'transistor_share_id must be the id from share.transistor.fm/s/<id>');
                    $failed++;
                    continue;
                }
                $host = (string) apply_filters('requestdesk_transistor_share_host', 'https://share.transistor.fm');  // hardcode-ok: Transistor's public player host, the only place a share id resolves; filterable
                $wanted['cmb_thst_audio_embed_code'] = '<iframe width="100%" height="180" frameborder="no" scrolling="no" seamless src="' . esc_url($host . '/e/' . $share) . '"></iframe>';
                $wanted['cmb_thst_audio_embed'] = esc_url_raw($host . '/s/' . $share);
            }
            if (empty($wanted)) {
                $results[] = array('post_id' => $id, 'ok' => false, 'error' => 'nothing to set');
                $failed++;
                continue;
            }

            $before = array();
            $ok = true;
            foreach ($wanted as $meta_key => $value) {
                $before[$meta_key] = (string) get_post_meta($id, $meta_key, true);
                if ($dry_run) {
                    continue;
                }
                update_post_meta($id, $meta_key, $value);
                if ((string) get_post_meta($id, $meta_key, true) !== $value) {
                    $ok = false;
                }
            }
            if (!$ok) {
                $failed++;
            }
            $results[] = array(
                'post_id' => $id,
                'title'   => get_the_title($id),
                'before'  => $before,
                'after'   => $wanted,
                'ok'      => $ok,
            );
        }

        return array(
            'dry_run' => $dry_run,
            'count'   => count($results),
            'failed'  => $failed,
            'results' => $results,
        );
    }

    /**
     * POST /image-alt: set alt on matching images in one post's content.
     */
    /**
     * POST /seo-meta/<post_id>: write the SEO description and/or title as post
     * meta only. No wp_update_post, so title, status, categories, dates and
     * content are untouched. Every write is read back; a value that did not
     * persist is a 500, never a silent success.
     */
    public function set_seo_meta($request) {
        $post_id = (int) $request->get_param('post_id');
        $post = get_post($post_id);
        if (!$post || !in_array($post->post_type, requestdesk_content_post_types(), true)) {
            return new WP_Error('post_not_found', 'No post or page with ID ' . $post_id . '.', array('status' => 404));
        }

        $fields = array();
        foreach (array('meta_description' => 'description', 'meta_title' => 'title') as $param => $kind) {
            $raw = $request->get_param($param);
            if ($raw === null) {
                continue;
            }
            $value = trim(sanitize_textarea_field((string) $raw));
            if ($value === '') {
                return new WP_Error('empty_' . $param, $param . ' is empty. Clearing a value is done in wp-admin.', array('status' => 400));
            }
            $fields[$kind] = $value;
        }
        if (empty($fields)) {
            return new WP_Error('nothing_to_set', 'Pass meta_description, meta_title or both.', array('status' => 400));
        }

        $yoast_active = defined('WPSEO_VERSION') || class_exists('WPSEO_Options');
        $keys = array(
            'description' => array('_requestdesk_seo_description'),
            'title' => array('_requestdesk_seo_title'),
        );
        if ($yoast_active) {
            $keys['description'][] = '_yoast_wpseo_metadesc';
            $keys['title'][] = '_yoast_wpseo_title';
        }

        $plan = array();
        foreach ($fields as $kind => $value) {
            foreach ($keys[$kind] as $meta_key) {
                $plan[$meta_key] = array(
                    'before' => (string) get_post_meta($post_id, $meta_key, true),
                    'after' => $value,
                );
            }
        }

        if ((bool) $request->get_param('dry_run')) {
            return rest_ensure_response(array(
                'success' => true,
                'dry_run' => true,
                'post_id' => $post_id,
                'yoast_active' => $yoast_active,
                'fields' => $plan,
            ));
        }

        $failed = array();
        foreach ($plan as $meta_key => $change) {
            update_post_meta($post_id, $meta_key, $change['after']);
            if ((string) get_post_meta($post_id, $meta_key, true) !== $change['after']) {
                $failed[] = $meta_key;
                error_log("[RequestDesk] seo-meta: {$meta_key} did not persist on post {$post_id}");
            }
        }
        if (!empty($failed)) {
            return new WP_Error('seo_meta_not_saved', 'These fields did not persist: ' . implode(', ', $failed), array('status' => 500, 'fields' => $plan));
        }
        clean_post_cache($post_id);

        return rest_ensure_response(array(
            'success' => true,
            'post_id' => $post_id,
            'yoast_active' => $yoast_active,
            'fields' => $plan,
        ));
    }

    /**
     * POST /author-bio/<user_id>: write a user's biographical info. Only the
     * "description" user meta changes. The value is read back; a bio that did
     * not persist is a 500, never a silent success.
     */
    public function set_author_bio($request) {
        $user_id = (int) $request->get_param('user_id');
        $user = get_userdata($user_id);
        if (!$user) {
            return new WP_Error('user_not_found', 'No user with ID ' . $user_id . '.', array('status' => 404));
        }
        $bio = trim(sanitize_textarea_field((string) $request->get_param('bio')));
        if ($bio === '') {
            return new WP_Error('empty_bio', 'bio is empty. Clearing a bio is done in wp-admin.', array('status' => 400));
        }
        $before = (string) get_user_meta($user_id, 'description', true);
        $result = array(
            'user_id' => $user_id,
            'display_name' => $user->display_name,
            'nicename' => $user->user_nicename,
            'published_posts' => (int) count_user_posts($user_id, 'post', true),
            'before' => $before,
            'after' => $bio,
        );
        if ((bool) $request->get_param('dry_run')) {
            return rest_ensure_response(array('success' => true, 'dry_run' => true) + $result);
        }
        update_user_meta($user_id, 'description', $bio);
        clean_user_cache($user_id);
        if ((string) get_user_meta($user_id, 'description', true) !== $bio) {
            error_log("[RequestDesk] author-bio: description did not persist on user {$user_id}");
            return new WP_Error('bio_not_saved', 'The bio did not persist on user ' . $user_id . '.', array('status' => 500));
        }
        return rest_ensure_response(array('success' => true) + $result);
    }

    public function set_image_alt($request) {
        global $wpdb;

        $post_id = (int) $request->get_param('post_id');
        $post = get_post($post_id);
        if (!$post || !in_array($post->post_type, requestdesk_content_post_types(), true)) {
            return new WP_Error('post_not_found', 'No post or page with ID ' . $post_id . '.', array('status' => 404));
        }
        if (!class_exists('WP_HTML_Tag_Processor')) {
            return new WP_Error('unsupported', 'WordPress 6.2 or later is required.', array('status' => 500));
        }

        $wanted = array();
        foreach ((array) $request->get_param('images') as $img) {
            if (!is_array($img) || empty($img['src']) || !array_key_exists('alt', $img)) {
                return new WP_Error('bad_image', 'Each image needs src and alt.', array('status' => 400));
            }
            $wanted[$this->normalize_img_src($img['src'])] = sanitize_text_field((string) $img['alt']);
        }
        if (empty($wanted)) {
            return new WP_Error('no_images', 'Pass at least one image.', array('status' => 400));
        }

        $dry_run = (bool) $request->get_param('dry_run');
        $content = $post->post_content;
        $matched = array();
        $attachment_ids = array();

        // 1) GenerateBlocks media blocks keep src/alt in htmlAttributes too;
        //    update them so the editor does not flag the block as invalid.
        $content = preg_replace_callback('#<!-- wp:generateblocks/media (\{.*?\}) (/)?-->#s', function ($m) use ($wanted, &$matched, &$attachment_ids) {
            $attrs = json_decode($m[1], true);
            $src = isset($attrs['htmlAttributes']['src']) ? $this->normalize_img_src($attrs['htmlAttributes']['src']) : '';
            if ($src === '' || !array_key_exists($src, $wanted)) {
                return $m[0];
            }
            $attrs['htmlAttributes']['alt'] = $wanted[$src];
            if (!empty($attrs['mediaId'])) {
                $attachment_ids[(int) $attrs['mediaId']] = array($src, $wanted[$src]);
            }
            $matched[$src] = true;
            return '<!-- wp:generateblocks/media ' . serialize_block_attributes($attrs) . ' ' . (isset($m[2]) ? $m[2] : '') . '-->';
        }, $content);

        // 2) The <img> tags themselves.
        $processor = new WP_HTML_Tag_Processor($content);
        $changes = array();
        while ($processor->next_tag('img')) {
            $src = $this->normalize_img_src($processor->get_attribute('src'));
            if (!array_key_exists($src, $wanted)) {
                continue;
            }
            $old = $processor->get_attribute('alt');
            $processor->set_attribute('alt', $wanted[$src]);
            $class = (string) $processor->get_attribute('class');
            if (preg_match('/\bwp-image-(\d+)\b/', $class, $cm)) {
                $attachment_ids[(int) $cm[1]] = array($src, $wanted[$src]);
            }
            $matched[$src] = true;
            $changes[] = array('src' => $src, 'alt_before' => $old, 'alt_after' => $wanted[$src]);
        }
        $content = $processor->get_updated_html();

        $not_found = array_values(array_diff(array_keys($wanted), array_keys($matched)));

        // 3) Media-library alt, only when empty and only when the attachment
        //    really is this image (imported blocks can carry foreign mediaIds).
        $library = array();
        foreach ($attachment_ids as $aid => $pair) {
            $url = wp_get_attachment_url($aid);
            if (!$url || basename($this->normalize_img_src($url)) !== basename(preg_replace('/-\d+x\d+(?=\.\w+$)/', '', $pair[0])) && basename($this->normalize_img_src($url)) !== basename($pair[0])) {
                continue;
            }
            if (trim((string) get_post_meta($aid, '_wp_attachment_image_alt', true)) === '') {
                $library[] = $aid;
                if (!$dry_run) {
                    update_post_meta($aid, '_wp_attachment_image_alt', $pair[1]);
                }
            }
        }

        $changed = $content !== $post->post_content;
        if (!$dry_run && $changed) {
            wp_save_post_revision($post_id);
            $wpdb->update($wpdb->posts, array('post_content' => $content), array('ID' => $post_id), array('%s'), array('%d'));
            clean_post_cache($post_id);
        }

        return new WP_REST_Response(array(
            'success' => empty($not_found),
            'dry_run' => $dry_run,
            'post_id' => $post_id,
            'content_changed' => $changed,
            'img_tags_updated' => count($changes),
            'changes' => $changes,
            'media_library_alt_set' => $library,
            'not_found' => $not_found,
        ), 200);
    }

    /**
     * Test connection endpoint
     */
    public function test_connection($request) {
        $settings = get_option('requestdesk_settings', array());

        return new WP_REST_Response(array(
            'success' => true,
            'message' => 'Connection successful',
            'wordpress_version' => get_bloginfo('version'),
            'plugin_version' => REQUESTDESK_VERSION,
            'site_url' => home_url(),
            'capabilities' => array(
                'posts' => true,
                'pages' => true,
                'publish' => true,
                'categories' => true,
                'tags' => true
            ),
            'site_info' => array(
                'name' => get_bloginfo('name'),
                'url' => home_url(),
                'version' => get_bloginfo('version'),
                'plugin_version' => REQUESTDESK_VERSION,
                'capabilities' => array(
                    'posts' => true,
                    'pages' => true,
                    'publish' => true,
                    'categories' => true,
                    'tags' => true
                )
            ),
            'settings' => array(
                'debug_mode' => $settings['debug_mode'] ?? false,
                'allowed_post_types' => $settings['allowed_post_types'] ?? array('post'),
                'default_post_status' => $settings['default_post_status'] ?? 'draft'
            )
        ), 200);
    }

    /**
     * Pull posts for RequestDesk knowledge chunks
     */
    public function pull_posts_for_knowledge($request) {
        try {
            $per_page = $request->get_param('per_page') ?: 50;
            $offset = $request->get_param('offset') ?: 0;
            $modified_since = $request->get_param('modified_since');
            $include_content = $request->get_param('include_content') === true || $request->get_param('include_content') === 'true';
            $post_status = $request->get_param('status') ?: 'publish';
            $ids_only = $request->get_param('ids_only') === true || $request->get_param('ids_only') === 'true';
            $ids_param = $request->get_param('ids');
            $id_list = array();
            if (!empty($ids_param)) {
                $id_list = array_values(array_filter(array_map('intval', explode(',', $ids_param))));
                $id_list = array_slice(array_unique($id_list), 0, 100);
            }
            if ($ids_only) {
                $include_content = false;
            }

            // Allow comma-separated statuses (e.g., "publish,pending,draft,future")
            $status_array = array_map('trim', explode(',', $post_status));
            $valid_statuses = array('publish', 'draft', 'pending', 'future', 'private');
            $status_array = array_intersect($status_array, $valid_statuses);
            if (empty($status_array)) {
                $status_array = array('publish');
            }

            // Build WP_Query arguments
            $args = array(
                'post_type' => 'post',
                'post_status' => count($status_array) === 1 ? $status_array[0] : $status_array,
                'posts_per_page' => $per_page,
                'offset' => $offset,
                // Newest-modified first, with the post ID as a tie-breaker.
                // Many posts share one post_modified value (bulk edits,
                // migrations), and MySQL returns tied rows in no fixed order,
                // so an offset walk over `modified` alone skipped some posts
                // and returned others twice. 2026-09-25: a 758-post pull
                // yielded 753 distinct posts; the missed ones were never
                // embedded in the RequestDesk collection.
                'orderby' => array('modified' => 'DESC', 'ID' => 'DESC'),
                'no_found_rows' => false // We need total count
            );

            // Add date filter if specified
            if (!empty($modified_since)) {
                $args['date_query'] = array(
                    array(
                        'column' => 'post_modified',
                        'after' => $modified_since,
                        'inclusive' => true
                    )
                );
            }

            // Explicit IDs win over paging and the date filter: the caller
            // already knows which posts it wants and is asking for exactly those.
            if (!empty($id_list)) {
                $args['post__in'] = $id_list;
                $args['posts_per_page'] = count($id_list);
                $args['offset'] = 0;
                unset($args['date_query']);
            }

            $query = new WP_Query($args);
            $posts = array();

            foreach ($query->posts as $post) {
                // Debug date processing
                $published_timestamp = strtotime($post->post_date);
                $modified_timestamp = strtotime($post->post_modified);

                if ($ids_only) {
                    $posts[] = array(
                        'id' => $post->ID,
                        'published_date' => $published_timestamp ? date('c', $published_timestamp) : null,
                        'modified_date' => $modified_timestamp ? date('c', $modified_timestamp) : null,
                    );
                    continue;
                }

                // Get featured image URLs in different sizes (with safety checks)
                $featured_image_id = null;
                $featured_image_url = null;
                $featured_image_medium = null;
                $featured_image_thumbnail = null;

                if (function_exists('get_post_thumbnail_id') && function_exists('get_the_post_thumbnail_url')) {
                    $featured_image_id = get_post_thumbnail_id($post->ID);
                    if ($featured_image_id) {
                        $featured_image_url = get_the_post_thumbnail_url($post->ID, 'full');
                        $featured_image_medium = get_the_post_thumbnail_url($post->ID, 'medium');
                        $featured_image_thumbnail = get_the_post_thumbnail_url($post->ID, 'thumbnail');
                    }
                }

                $post_data = array(
                    'id' => $post->ID,
                    'title' => $post->post_title,
                    'slug' => $post->post_name,
                    'url' => get_permalink($post->ID),
                    'excerpt' => function_exists('get_the_excerpt') ? get_the_excerpt($post) : '',
                    'published_date' => $published_timestamp ? date('c', $published_timestamp) : null,
                    'modified_date' => $modified_timestamp ? date('c', $modified_timestamp) : null,
                    'author' => get_the_author_meta('display_name', $post->post_author),
                    'categories' => wp_get_post_categories($post->ID, array('fields' => 'names')),
                    'tags' => wp_get_post_tags($post->ID, array('fields' => 'names')),
                    'word_count' => str_word_count(strip_tags($post->post_content)),
                    'featured_image_url' => $featured_image_url
                );

                // Add content if requested
                if ($include_content) {
                    $post_data['content'] = apply_filters('the_content', $post->post_content);
                }

                $posts[] = $post_data;
            }

            // Get site info
            $site_info = array(
                'name' => get_bloginfo('name'),
                'description' => get_bloginfo('description'),
                'url' => home_url(),
                'version' => get_bloginfo('version'),
                'language' => get_locale()
            );

            $total_posts = $query->found_posts;

            // Log the sync
            $this->log_sync('posts', count($posts), 'success');

            return new WP_REST_Response(array(
                'success' => true,
                'posts' => $posts,
                'site_info' => $site_info,
                'pagination' => array(
                    'per_page' => (int) $per_page,
                    'offset' => (int) $offset,
                    'total' => $total_posts,
                    'has_more' => ($offset + $per_page) < $total_posts
                )
            ), 200);

        } catch (Exception $e) {
            $this->log_sync('posts', 0, 'error', $e->getMessage());

            return new WP_Error(
                'pull_posts_error',
                'Failed to pull posts: ' . $e->getMessage(),
                array('status' => 500)
            );
        }
    }

    /**
     * Pull pages for RequestDesk knowledge chunks (NEW in v1.3.0)
     */
    public function pull_pages_for_knowledge($request) {
        try {
            $per_page = $request->get_param('per_page') ?: 50;
            $offset = $request->get_param('offset') ?: 0;
            $modified_since = $request->get_param('modified_since');
            $include_content = $request->get_param('include_content') === true || $request->get_param('include_content') === 'true';

            // Build WP_Query arguments for pages
            $args = array(
                'post_type' => 'page',
                'post_status' => 'publish',
                'posts_per_page' => $per_page,
                'offset' => $offset,
                // Newest-modified first, with the post ID as a tie-breaker.
                // Many posts share one post_modified value (bulk edits,
                // migrations), and MySQL returns tied rows in no fixed order,
                // so an offset walk over `modified` alone skipped some posts
                // and returned others twice. 2026-09-25: a 758-post pull
                // yielded 753 distinct posts; the missed ones were never
                // embedded in the RequestDesk collection.
                'orderby' => array('modified' => 'DESC', 'ID' => 'DESC'),
                'no_found_rows' => false // We need total count
            );

            // Add date filter if specified
            if (!empty($modified_since)) {
                $args['date_query'] = array(
                    array(
                        'column' => 'post_modified',
                        'after' => $modified_since,
                        'inclusive' => true
                    )
                );
            }

            $query = new WP_Query($args);
            $pages = array();

            foreach ($query->posts as $page) {
                $page_data = array(
                    'id' => $page->ID,
                    'title' => $page->post_title,
                    'slug' => $page->post_name,
                    'url' => get_permalink($page->ID),
                    'excerpt' => get_the_excerpt($page),
                    'published_date' => date('c', strtotime($page->post_date)),
                    'modified_date' => date('c', strtotime($page->post_modified)),
                    'author' => get_the_author_meta('display_name', $page->post_author),
                    'parent' => $page->post_parent,
                    'menu_order' => $page->menu_order,
                    'word_count' => str_word_count(strip_tags($page->post_content)),
                    'featured_image_url' => get_the_post_thumbnail_url($page->ID, 'full') ?: null
                );

                // Add content if requested
                if ($include_content) {
                    $page_data['content'] = apply_filters('the_content', $page->post_content);
                }

                $pages[] = $page_data;
            }

            // Get site info
            $site_info = array(
                'name' => get_bloginfo('name'),
                'description' => get_bloginfo('description'),
                'url' => home_url(),
                'version' => get_bloginfo('version'),
                'language' => get_locale()
            );

            $total_pages = $query->found_posts;

            // Log the sync
            $this->log_sync('pages', count($pages), 'success');

            return new WP_REST_Response(array(
                'success' => true,
                'pages' => $pages,
                'site_info' => $site_info,
                'pagination' => array(
                    'per_page' => (int) $per_page,
                    'offset' => (int) $offset,
                    'total' => $total_pages,
                    'has_more' => ($offset + $per_page) < $total_pages
                )
            ), 200);

        } catch (Exception $e) {
            $this->log_sync('pages', 0, 'error', $e->getMessage());

            return new WP_Error(
                'pull_pages_error',
                'Failed to pull pages: ' . $e->getMessage(),
                array('status' => 500)
            );
        }
    }

    /**
     * Pull all categories for RequestDesk taxonomy sync
     */
    public function pull_categories($request) {
        try {
            $terms = get_terms(array(
                'taxonomy' => 'category',
                'hide_empty' => false,
                'orderby' => 'name',
                'order' => 'ASC',
            ));

            if (is_wp_error($terms)) {
                return new WP_Error(
                    'pull_categories_error',
                    'Failed to get categories: ' . $terms->get_error_message(),
                    array('status' => 500)
                );
            }

            $categories = array();
            foreach ($terms as $term) {
                $categories[] = array(
                    'id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                    'description' => $term->description,
                    'parent' => $term->parent,
                    'count' => $term->count,
                );
            }

            $this->log_sync('categories', count($categories), 'success');

            return new WP_REST_Response(array(
                'success' => true,
                'categories' => $categories,
                'total' => count($categories),
            ), 200);

        } catch (Exception $e) {
            $this->log_sync('categories', 0, 'error', $e->getMessage());

            return new WP_Error(
                'pull_categories_error',
                'Failed to pull categories: ' . $e->getMessage(),
                array('status' => 500)
            );
        }
    }

    /**
     * Pull all tags for RequestDesk taxonomy sync
     */
    public function pull_tags($request) {
        try {
            $terms = get_terms(array(
                'taxonomy' => 'post_tag',
                'hide_empty' => false,
                'orderby' => 'name',
                'order' => 'ASC',
            ));

            if (is_wp_error($terms)) {
                return new WP_Error(
                    'pull_tags_error',
                    'Failed to get tags: ' . $terms->get_error_message(),
                    array('status' => 500)
                );
            }

            $tags = array();
            foreach ($terms as $term) {
                $tags[] = array(
                    'id' => $term->term_id,
                    'name' => $term->name,
                    'slug' => $term->slug,
                    'description' => $term->description,
                    'count' => $term->count,
                );
            }

            $this->log_sync('tags', count($tags), 'success');

            return new WP_REST_Response(array(
                'success' => true,
                'tags' => $tags,
                'total' => count($tags),
            ), 200);

        } catch (Exception $e) {
            $this->log_sync('tags', 0, 'error', $e->getMessage());

            return new WP_Error(
                'pull_tags_error',
                'Failed to pull tags: ' . $e->getMessage(),
                array('status' => 500)
            );
        }
    }

    /**
     * Publish content to WordPress
     */
    public function publish_content($request) {
        try {
            // Optional fields arrive as null when the caller leaves them out.
            // WordPress's sanitizers expect strings, and on PHP 8.1+ a null logs
            // a deprecation notice on every publish, so read them as strings.
            $str = function ($name) use ($request) {
                $value = $request->get_param($name);
                return is_scalar($value) ? (string) $value : '';
            };

            $title = sanitize_text_field($str('title'));
            // Allowlisted player iframes (Transistor, YouTube, Vimeo) must survive
            // both this kses pass and the one wp_insert_post runs on save.
            add_filter('wp_kses_allowed_html', array(__CLASS__, 'allow_embed_iframes'), 10, 2);
            $content = wp_kses_post(self::strip_foreign_iframes($str('content')));
            $status = sanitize_text_field($str('status')) ?: 'draft';
            $ticket_id = sanitize_text_field($str('ticket_id'));
            $agent_id = sanitize_text_field($str('agent_id'));
            $featured_image = esc_url_raw($str('featured_image'));
            $excerpt = sanitize_textarea_field($str('excerpt'));
            $categories = $request->get_param('categories') ?: array();
            $tags = $request->get_param('tags') ?: array();
            $post_id = sanitize_text_field($str('post_id'));

            // SEO meta (first non-empty alias wins, same pattern as post_date).
            $meta_title = sanitize_text_field($str('meta_title'));
            if ($meta_title === '') {
                $meta_title = sanitize_text_field($str('seo_title'));
            }
            $meta_description = sanitize_textarea_field($str('meta_description'));
            if ($meta_description === '') {
                $meta_description = sanitize_textarea_field($str('seo_description'));
            }
            $focus_keyphrase = sanitize_text_field($str('focus_keyphrase'));

            $is_update = !empty($post_id);

            // Content type. Empty means a native post, as before. Anything else
            // must be a type owned by a headless site; an unknown type is an
            // error, never quietly published as a post somewhere it does not belong.
            $post_type = sanitize_key($str('post_type')) ?: 'post';
            $site_type = null;
            if ($post_type !== 'post') {
                $site_type = class_exists('RequestDesk_Headless_Sites') ? RequestDesk_Headless_Sites::find_type($post_type) : null;
                if (!$site_type) {
                    return new WP_Error('invalid_post_type', "post_type '$post_type' is not post or a headless-site type on this install.", array('status' => 400));
                }
            }
            $fields = $request->get_param('fields');
            if ($fields !== null && !is_array($fields)) {
                return new WP_Error('invalid_fields', 'fields must be an object of field key => value.', array('status' => 400));
            }
            if ($fields && !$site_type) {
                return new WP_Error('invalid_fields', 'fields apply only to a headless-site post_type.', array('status' => 400));
            }
            if ($fields) {
                $known = array_map(function ($f) { return $f['key']; }, $site_type['type']['fields']);
                $unknown = array_diff(array_keys($fields), $known);
                if ($unknown) {
                    return new WP_Error('unknown_fields', "Type $post_type has no field(s): " . implode(', ', $unknown), array('status' => 400));
                }
            }
            $authors = $request->get_param('authors');
            if ($authors !== null && (!is_array($authors) || !$site_type || empty($site_type['site']['authors']))) {
                return new WP_Error('invalid_authors', 'authors is a list of author names and applies only to a headless site with an author type.', array('status' => 400));
            }
            $site_tax = array('category' => null, 'tag' => null);
            if ($site_type) {
                foreach (RequestDesk_Headless_Sites::type_taxonomies($site_type['site'], $site_type['type']) as $x) {
                    if ($x['role'] !== '') {
                        $site_tax[$x['role']] = $x['slug'];
                    }
                }
                foreach (array('categories' => 'category', 'tags' => 'tag') as $param => $role) {
                    $given = $request->get_param($param);
                    if (!empty($given) && !$site_tax[$role]) {
                        return new WP_Error('invalid_' . $param, "Type $post_type has no $role-role taxonomy, so $param cannot be set.", array('status' => 400));
                    }
                }
            }

            $author = absint($request->get_param('author'));
            $slug = sanitize_title($str('slug'));
            // Accept post_date, date, or date_gmt as the publish-date input (first non-empty wins).
            $post_date = sanitize_text_field($str('post_date'));
            if (empty($post_date)) {
                $post_date = sanitize_text_field($str('date'));
            }
            if (empty($post_date)) {
                $post_date = sanitize_text_field($str('date_gmt'));
            }

            // Track author resolution so we can echo the result in the response and log silent failures.
            $author_set = false;
            $author_failure_reason = null;

            // Prepare post data
            $post_data = array(
                'post_title' => $title,
                'post_status' => $status,
                'post_type' => $post_type
            );

            // Only set content if provided (allows metadata-only updates)
            if (!empty($content)) {
                $post_data['post_content'] = $content;
            }

            // Set slug if provided (preserves URL structure during migrations)
            if (!empty($slug)) {
                $post_data['post_name'] = $slug;
            }

            // Set original publication date if provided.
            //
            // edit_date is not optional here. wp_update_post() carries a guard --
            // "Drafts shouldn't be assigned a date unless explicitly done so by
            // the user" -- that fires when the EXISTING row is a draft whose
            // post_date_gmt is still 0000-00-00 00:00:00, which is every draft
            // this connector creates. With edit_date empty it overwrites the date
            // just set with current_time('mysql') and blanks post_date_gmt. Core
            // then reads a post_date_gmt inside the next minute and demotes
            // 'future' to 'publish' (wp_insert_post), so a post scheduled through
            // this endpoint went live the moment it was scheduled and reported
            // success: CC post 23206 published ~12h early on 2026-09-20, and two
            // Talk Commerce posts did the same on 2026-09-01. edit_date tells core
            // the date is deliberate; core reads it nowhere else.
            if (!empty($post_date)) {
                $post_data['post_date'] = $post_date;
                $post_data['post_date_gmt'] = get_gmt_from_date($post_date);
                $post_data['edit_date'] = true;
            }

            // Set author if provided and valid. Log silent failures so they stop being silent.
            if ($author > 0) {
                $user = get_user_by('id', $author);
                if ($user) {
                    $post_data['post_author'] = $author;
                    $author_set = true;
                } else {
                    $author_failure_reason = "User ID {$author} not found on this site";
                    error_log("[RequestDesk] publish_content: {$author_failure_reason}");
                }
            }

            // Add excerpt if provided
            if (!empty($excerpt)) {
                $post_data['post_excerpt'] = $excerpt;
            }

            if ($is_update) {
                // Update existing post
                $existing_post = get_post($post_id);

                if (!$existing_post) {
                    throw new Exception("No content found at ID {$post_id}; refusing to update.");
                }
                if ($str('post_type') !== '' && $existing_post->post_type !== $post_type) {
                    return new WP_Error('post_type_mismatch', "Post {$post_id} is a {$existing_post->post_type}; an update cannot change it to $post_type.", array('status' => 400));
                }

                // PRESERVE THE EXISTING CONTENT TYPE.
                //
                // $post_data hardcodes post_type => 'post' for the create path.
                // Passing that into wp_update_post() coerces the existing row,
                // so updating a PAGE through this endpoint silently converted it
                // into a blog post: the permalink moved to /blog/<slug>/, the
                // canonical URL started returning 404, and the call still
                // reported success. That happened to two live service pages
                // (20924 /services/content-in-commerce/shopify-content-services/
                // and 20953 /hubspot-audit/) on 2026-07-21.
                //
                // An update must never change what kind of content something is.
                // Whatever the row already is, it stays.
                $post_data['post_type'] = $existing_post->post_type;

                $post_data['ID'] = $post_id;
                $result = wp_update_post($post_data, true);

                if (is_wp_error($result) || $result === 0) {
                    throw new Exception('Failed to update post: ' . (is_wp_error($result) ? $result->get_error_message() : 'Post not found'));
                }
            } else {
                // Check for duplicate before creating
                // Look for existing post with same slug or title (any status)
                $check_slug = !empty($slug) ? $slug : sanitize_title($title);
                $existing = get_posts(array(
                    'name' => $check_slug,
                    'post_type' => $post_type,
                    'post_status' => array('publish', 'draft', 'pending', 'future', 'private'),
                    'numberposts' => 1,
                ));
                if (!empty($existing)) {
                    // Post with this slug already exists - update it instead of creating duplicate
                    $post_id = $existing[0]->ID;
                    $post_data['ID'] = $post_id;
                    $result = wp_update_post($post_data);
                    if (is_wp_error($result) || $result === 0) {
                        throw new Exception('Failed to update existing post: ' . (is_wp_error($result) ? $result->get_error_message() : 'Update failed'));
                    }
                    // Skip to featured image/category handling below
                } else {
                    // Create new post
                    $post_id = wp_insert_post($post_data);

                    if (is_wp_error($post_id)) {
                        throw new Exception('Failed to create post: ' . $post_id->get_error_message());
                    }
                }
            }

            // Handle featured image
            if (!empty($featured_image)) {
                $this->set_featured_image_from_url($post_id, $featured_image);
            }

            // Headless-site types: categories and tags go to the site's own
            // taxonomies, authors to its author type, fields to their meta keys.
            if ($site_type) {
                foreach (array('category' => $categories, 'tag' => $tags) as $role => $names) {
                    if (!empty($names) && is_array($names)) {
                        $set = $this->set_terms_by_name($post_id, $site_tax[$role], $names);
                        if ($role === 'category') {
                            $category_ids = $set;
                        } else {
                            $tag_names = $set;
                        }
                    }
                }
                $categories = array();
                $tags = array();
                if (is_array($authors) && $authors) {
                    $this->set_terms_by_name($post_id, RequestDesk_Headless_Sites::author_taxonomy($site_type['site']), $authors);
                }
                if ($fields) {
                    RequestDesk_Headless_Sites::write_fields($post_id, $site_type['type'], $fields);
                }
            }

            // Handle categories
            if (!empty($categories) && is_array($categories)) {
                $category_ids = array();
                foreach ($categories as $category_name) {
                    $category = get_category_by_slug(sanitize_title($category_name));
                    if (!$category) {
                        // Create category if it doesn't exist using wp_insert_term
                        $new_category = wp_insert_term(
                            sanitize_text_field($category_name),
                            'category'
                        );
                        if (!is_wp_error($new_category)) {
                            $category_ids[] = $new_category['term_id'];
                        }
                    } else {
                        $category_ids[] = $category->term_id;
                    }
                }
                if (!empty($category_ids)) {
                    wp_set_post_categories($post_id, $category_ids);
                }
            }

            // Handle tags
            if (!empty($tags) && is_array($tags)) {
                $tag_names = array_map('sanitize_text_field', $tags);
                wp_set_post_tags($post_id, $tag_names);
            }

            // Handle Polylang language assignment
            $language = sanitize_text_field($request->get_param('language'));
            $translation_of = absint($request->get_param('translation_of'));
            if (!empty($language) && function_exists('pll_set_post_language')) {
                pll_set_post_language($post_id, $language);

                // Link as translation of an existing post
                if ($translation_of > 0 && function_exists('pll_save_post_translations')) {
                    $existing_lang = pll_get_post_language($translation_of);
                    if ($existing_lang) {
                        // Build complete translations array with both languages
                        $translations = array(
                            $existing_lang => $translation_of,
                            $language => $post_id
                        );
                        pll_save_post_translations($translations);
                    }
                }
            }

            // Add metadata for tracking
            if ($ticket_id) {
                update_post_meta($post_id, '_requestdesk_ticket_id', $ticket_id);
            }
            if ($agent_id) {
                update_post_meta($post_id, '_requestdesk_agent_id', $agent_id);
            }

            // SEO meta. Written only when a value was supplied, so an update
            // that omits a field leaves the stored value alone -- the same
            // asymmetry content and tags already have. Clearing a field is a
            // deliberate act in wp-admin, never a side effect of a re-publish.
            $seo_meta_set = array();
            $seo_meta_map = array(
                '_requestdesk_seo_title' => $meta_title,
                '_requestdesk_seo_description' => $meta_description,
                '_requestdesk_focus_keyphrase' => $focus_keyphrase,
            );
            foreach ($seo_meta_map as $meta_key => $meta_value) {
                if ($meta_value === '') {
                    continue;
                }
                update_post_meta($post_id, $meta_key, $meta_value);
                // Read back: the response is the only witness the caller gets,
                // and a meta write can be filtered away by another plugin.
                if ((string) get_post_meta($post_id, $meta_key, true) === (string) $meta_value) {
                    $seo_meta_set[] = $meta_key;
                } else {
                    error_log("[RequestDesk] publish_content: {$meta_key} did not persist on post {$post_id}");
                }
            }

            // Verify post_author actually persisted. Some Magento-style replication, plugin
            // hooks, or default-author filters can override it after wp_insert_post.
            // If it did not stick, force-update once and re-check.
            $author_id_actual = null;
            if ($author_set) {
                $check_post = get_post($post_id);
                $author_id_actual = $check_post ? (int) $check_post->post_author : null;
                if ($author_id_actual !== $author) {
                    error_log("[RequestDesk] publish_content: post_author mismatch after save. expected={$author} actual={$author_id_actual}. Forcing update.");
                    wp_update_post(array('ID' => $post_id, 'post_author' => $author));
                    $check_post = get_post($post_id);
                    $author_id_actual = $check_post ? (int) $check_post->post_author : null;
                    if ($author_id_actual !== $author) {
                        $author_set = false;
                        $author_failure_reason = "post_author did not persist after force-update (still {$author_id_actual})";
                        error_log("[RequestDesk] publish_content: {$author_failure_reason}");
                    }
                }
            }

            // Verify post_date persisted similarly, since the stored value can be reformatted.
            $post_date_set = false;
            $post_date_actual = null;
            if (!empty($post_date)) {
                $check_post = isset($check_post) ? $check_post : get_post($post_id);
                $post_date_actual = $check_post ? $check_post->post_date : null;
                $post_date_set = !empty($post_date_actual);
            }

            // Log successful publish
            $this->log_sync('publish', 1, 'success', '', $ticket_id, $post_id, $agent_id);

            return new WP_REST_Response(array(
                'success' => true,
                'post_id' => $post_id,
                'post_type' => get_post_type($post_id),
                'post_url' => $site_type ? RequestDesk_Headless_Sites::item_url(get_post($post_id)) : get_permalink($post_id),
                'edit_url' => get_edit_post_link($post_id, 'raw'),
                'featured_image_set' => !empty($featured_image),
                'seo_meta_set' => $seo_meta_set,
                'categories_set' => count($category_ids ?? []),
                'tags_set' => count($tag_names ?? []),
                'author_set' => $author_set,
                'author_id' => $author_id_actual,
                'author_failure_reason' => $author_failure_reason,
                'post_date_set' => $post_date_set,
                'post_date' => $post_date_actual,
                // The status WordPress actually settled on, which is not always
                // the one that was asked for: 'future' with a missing or past
                // post_date is silently converted to 'publish'. Without this in
                // the response a caller cannot tell a SCHEDULED post from a
                // DRAFT or from one that just went live -- WP REST answers
                // rest_forbidden for the first two and post-identity is a
                // separate call. Two Talk Commerce posts published days early
                // on 2026-09-01 before anyone could see which had happened.
                'post_status' => get_post_status($post_id),
                'language' => !empty($language) ? $language : null,
                'translation_of' => $translation_of > 0 ? $translation_of : null
            ), 201);

        } catch (Exception $e) {
            $this->log_sync('publish', 0, 'error', $e->getMessage(), $ticket_id, null, $agent_id);

            return new WP_Error(
                'publish_error',
                'Failed to publish content: ' . $e->getMessage(),
                array('status' => 500)
            );
        } finally {
            remove_filter('wp_kses_allowed_html', array(__CLASS__, 'allow_embed_iframes'), 10);
        }
    }

    /**
     * Update featured image for existing post
     * Dedicated endpoint for EXISTING posts featured image updates
     */
    public function update_featured_image($request) {
        try {
            // Get parameters
            $post_id = sanitize_text_field($request->get_param('post_id'));
            $featured_image_url = esc_url_raw($request->get_param('featured_image_url'));

            // Validate post exists
            $post = get_post($post_id);
            if (!$post) {
                return new WP_Error(
                    'post_not_found',
                    'Post not found with ID: ' . $post_id,
                    array('status' => 404)
                );
            }

            $image_base64 = (string) $request->get_param('image_base64');
            $dry_run = (bool) $request->get_param('dry_run');

            if ($image_base64 !== '') {
                // A file sent in the request: validate it first, so a dry run and
                // a real upload judge the same bytes.
                $bytes = base64_decode($image_base64, true);
                if ($bytes === false || $bytes === '') {
                    return new WP_Error('invalid_image', 'image_base64 is not valid base64.', array('status' => 400));
                }
                if (strlen($bytes) > 8 * 1024 * 1024) {
                    return new WP_Error('image_too_large', 'Image is over 8 MB.', array('status' => 413));
                }
                $info = @getimagesizefromstring($bytes);
                $allowed = array('image/png' => 'png', 'image/jpeg' => 'jpg', 'image/webp' => 'webp', 'image/gif' => 'gif');
                if (!$info || !isset($allowed[$info['mime']])) {
                    return new WP_Error('invalid_image', 'The file is not a png, jpeg, webp or gif image.', array('status' => 400));
                }
                $name = sanitize_file_name((string) $request->get_param('filename'));
                if ($name === '' || !preg_match('/\.(png|jpe?g|webp|gif)$/i', $name)) {
                    $name = 'image-' . gmdate('Ymd-His') . '.' . $allowed[$info['mime']];
                }
                if ($dry_run) {
                    return new WP_REST_Response(array(
                        'success' => true,
                        'dry_run' => true,
                        'post_id' => $post_id,
                        'post_type' => $post->post_type,
                        'would_upload' => array('filename' => $name, 'mime' => $info['mime'], 'width' => $info[0], 'height' => $info[1], 'bytes' => strlen($bytes)),
                        'current_featured_image' => get_the_post_thumbnail_url($post_id, 'full') ?: null,
                    ), 200);
                }
                $attachment_id = $this->set_featured_image_from_bytes($post_id, $bytes, $name);
            } else {
                if ($featured_image_url === '') {
                    return new WP_Error('missing_image', 'Send featured_image_url or image_base64.', array('status' => 400));
                }
                if ($dry_run) {
                    return new WP_REST_Response(array(
                        'success' => true,
                        'dry_run' => true,
                        'post_id' => $post_id,
                        'post_type' => $post->post_type,
                        'would_download' => $featured_image_url,
                        'current_featured_image' => get_the_post_thumbnail_url($post_id, 'full') ?: null,
                    ), 200);
                }
                // Set featured image using existing method
                $attachment_id = $this->set_featured_image_from_url($post_id, $featured_image_url);
            }

            if ($attachment_id && !is_wp_error($attachment_id)) {
                $alt = (string) $request->get_param('alt');
                if ($alt !== '') {
                    update_post_meta($attachment_id, '_wp_attachment_image_alt', sanitize_text_field($alt));
                }
            }

            if ($attachment_id && !is_wp_error($attachment_id)) {
                return new WP_REST_Response(array(
                    'success' => true,
                    'message' => 'Featured image updated successfully',
                    'post_id' => $post_id,
                    'attachment_id' => $attachment_id,
                    'image_url' => wp_get_attachment_url($attachment_id),
                    'post_url' => get_permalink($post_id)
                ), 200);
            } else {
                $error_message = is_wp_error($attachment_id) ? $attachment_id->get_error_message() : 'Failed to set featured image';

                return new WP_Error(
                    'featured_image_failed',
                    $error_message,
                    array('status' => 500)
                );
            }

        } catch (Exception $e) {
            return new WP_Error(
                'update_featured_image_error',
                'Failed to update featured image: ' . $e->getMessage(),
                array('status' => 500)
            );
        }
    }


    /**
     * Set featured image from file bytes (already validated by the caller).
     * Same Media Library path as the URL version: media_handle_sideload.
     */
    private function set_featured_image_from_bytes($post_id, $bytes, $filename) {
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        $temp_file = wp_tempnam($filename);
        if (!$temp_file || file_put_contents($temp_file, $bytes) === false) {
            return new WP_Error('temp_write_failed', 'Could not write the image to a temporary file.');
        }
        $attachment_id = media_handle_sideload(array('name' => $filename, 'tmp_name' => $temp_file), $post_id);
        if (file_exists($temp_file)) {
            unlink($temp_file);
        }
        if (is_wp_error($attachment_id)) {
            return $attachment_id;
        }
        set_post_thumbnail($post_id, $attachment_id);
        return $attachment_id;
    }

    /**
     * Set featured image from URL
     */
    private function set_featured_image_from_url($post_id, $image_url) {
        if (empty($image_url)) {
            return false;
        }

        // Include WordPress media functions
        require_once(ABSPATH . 'wp-admin/includes/media.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        try {
            // Download image
            $temp_file = download_url($image_url);

            if (is_wp_error($temp_file)) {
                error_log('RequestDesk: Failed to download featured image: ' . $temp_file->get_error_message());
                return false;
            }

            // Prepare file array. basename() must run on the URL PATH only:
            // a signed CDN URL (e.g. a Canva export) carries a query string,
            // and basename() on the full URL yields a "filename" ending in
            // the signature, which media_handle_sideload rejects as an
            // invalid file type — silently, returning false.
            $url_path = parse_url($image_url, PHP_URL_PATH);
            $file_array = array(
                'name' => basename($url_path ?: $image_url),
                'tmp_name' => $temp_file
            );

            // Upload to media library
            $attachment_id = media_handle_sideload($file_array, $post_id);

            // Clean up temp file
            if (file_exists($temp_file)) {
                unlink($temp_file);
            }

            if (is_wp_error($attachment_id)) {
                error_log('RequestDesk: Failed to create attachment: ' . $attachment_id->get_error_message());
                return false;
            }

            // Set as featured image
            set_post_thumbnail($post_id, $attachment_id);

            return $attachment_id;

        } catch (Exception $e) {
            error_log('RequestDesk: Exception setting featured image: ' . $e->getMessage());

            // Clean up temp file if it exists
            if (isset($temp_file) && file_exists($temp_file)) {
                unlink($temp_file);
            }

            return false;
        }
    }

    /**
     * Create or update one event by slug.
     *
     * Events live in the database, and a site's files and database reach
     * production by different routes (Content Cucumber deploys files only), so
     * an event built on a local copy never arrives on its own. This route is how
     * an event gets onto a live site without wp-admin: the same API key as
     * /publish, the same sanitizing as the editor (RequestDesk_Event::save_values),
     * and only the meta keys sent are written, so an update can touch one field.
     *
     * The response carries the event as the headless API returns it, so a
     * caller can confirm what the site will show rather than trusting "success".
     */
    public function upsert_event($request) {
        if (!class_exists('RequestDesk_Event') || !post_type_exists(RequestDesk_Event::POST_TYPE)) {
            return new WP_Error('events_unavailable', 'Event module is not enabled on this site.', array('status' => 501));
        }

        $slug  = sanitize_title((string) $request->get_param('slug'));
        $title = sanitize_text_field((string) $request->get_param('title'));
        if ($slug === '' || $title === '') {
            return new WP_Error('invalid_event', 'slug and title are required.', array('status' => 400));
        }

        $meta = $request->get_param('meta');
        if ($meta !== null && !is_array($meta)) {
            return new WP_Error('invalid_meta', 'meta must be an object of event fields.', array('status' => 400));
        }
        $unknown = array_diff(array_keys((array) $meta), array_keys(RequestDesk_Event::fields()));
        if (!empty($unknown)) {
            return new WP_Error('unknown_meta', 'Unknown event fields: ' . implode(', ', $unknown), array('status' => 400));
        }

        // Statuses listed explicitly, not 'any': this request has no logged-in
        // user, and WP_Query drops a non-public post from a by-name lookup unless
        // its status was asked for by name. With 'any', updating a draft missed
        // it and created a duplicate (caught testing on CC local).
        $existing = get_posts(array(
            'post_type'   => RequestDesk_Event::POST_TYPE,
            'name'        => $slug,
            'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
            'numberposts' => 1,
        ));

        // Omitting status keeps an existing event's status (it used to reset to
        // draft); a new event starts as draft.
        $final_status = $request->get_param('status') ?: ($existing ? $existing[0]->post_status : 'draft');

        // What the event will look like after this save, to refuse a publish the
        // public API would silently drop (no start_date or city) and to report
        // exactly what changes.
        $fields  = RequestDesk_Event::fields();
        $merged  = array();
        $changes = array();
        foreach (array_keys($fields) as $k) {
            $merged[$k] = $existing ? (string) RequestDesk_Event::get($existing[0]->ID, $k) : '';
        }
        foreach ((array) $meta as $k => $v) {
            $new = RequestDesk_Event::sanitize_value($fields[$k], $v);
            if ($merged[$k] !== $new) {
                $changes[$k] = array('from' => $merged[$k], 'to' => $new);
            }
            $merged[$k] = $new;
        }
        if ($final_status === 'publish' && (empty($merged['start_date']) || empty($merged['city']))) {
            return new WP_Error('would_be_invisible', 'A published event needs start_date and city, or the public API leaves it out.', array('status' => 422));
        }
        if (!$existing) {
            $changes['_created'] = array('from' => null, 'to' => $slug);
        } else {
            if ($existing[0]->post_title !== $title) {
                $changes['_title'] = array('from' => $existing[0]->post_title, 'to' => $title);
            }
            if ($existing[0]->post_status !== $final_status) {
                $changes['_status'] = array('from' => $existing[0]->post_status, 'to' => $final_status);
            }
        }
        // Page body. Compared the way it will be saved (wp_kses_post), so a dry run lists a body change
        // instead of reporting "no changes" for an edit that only touches the content.
        if ($request->get_param('content') !== null) {
            $new_content = trim(wp_kses_post((string) $request->get_param('content')));
            $old_content = $existing ? trim((string) $existing[0]->post_content) : '';
            if ($new_content !== $old_content) {
                $changes['_content'] = array(
                    'from' => strlen($old_content) . ' bytes' . ($existing ? '' : ' (new event)'),
                    'to'   => strlen($new_content) . ' bytes',
                    'first_difference_at_byte' => (function ($a, $b) {
                        $n = min(strlen($a), strlen($b));
                        for ($i = 0; $i < $n; $i++) {
                            if ($a[$i] !== $b[$i]) {
                                return $i;
                            }
                        }
                        return $n;
                    })($old_content, $new_content),
                );
            }
        }
        if ($request->get_param('dry_run')) {
            return rest_ensure_response(array('success' => true, 'dry_run' => true, 'action' => $existing ? 'update' : 'create', 'changes' => $changes));
        }

        $postarr = array(
            'post_type'   => RequestDesk_Event::POST_TYPE,
            'post_title'  => $title,
            'post_name'   => $slug,
            'post_status' => $final_status,
        );
        if ($request->get_param('content') !== null) {
            $postarr['post_content'] = wp_kses_post((string) $request->get_param('content'));
        }

        if ($existing) {
            $postarr['ID'] = $existing[0]->ID;
            $post_id = wp_update_post(wp_slash($postarr), true);
        } else {
            $post_id = wp_insert_post(wp_slash($postarr), true);
        }
        if (is_wp_error($post_id)) {
            return new WP_Error('event_save_failed', $post_id->get_error_message(), array('status' => 500));
        }

        if (!empty($meta)) {
            RequestDesk_Event::save_values($post_id, $meta);
        }

        $post = get_post($post_id);
        // Verified by reading back, not by trusting the write.
        $mismatch = array();
        foreach ((array) $meta as $k => $v) {
            if ((string) RequestDesk_Event::get($post_id, $k) !== $merged[$k] && $k !== 'end_date') {
                $mismatch[] = $k;
            }
        }
        return rest_ensure_response(array(
            'success'   => empty($mismatch),
            'dry_run'   => false,
            'changes'   => $changes,
            'mismatch'  => $mismatch,
            'action'    => $existing ? 'updated' : 'created',
            'post_id'   => $post_id,
            'status'    => $post->post_status,
            'permalink' => get_permalink($post),
            // null when the event still lacks a start date or city; the site
            // leaves such an event out, so say so instead of reporting success alone.
            'event'     => RequestDesk_Event::format_for_api($post, true),
        ));
    }

    /**
     * Create or update one glossary term by slug, the same way upsert_event
     * does for events: only the fields sent are written, a dry run reports the
     * changes, and the result is read back rather than trusted.
     */
    public function upsert_glossary($request) {
        if (!class_exists('RequestDesk_Glossary') || !post_type_exists(RequestDesk_Glossary::POST_TYPE)) {
            return new WP_Error('glossary_unavailable', 'Glossary module is not enabled on this site.', array('status' => 501));
        }

        $slug  = sanitize_title((string) $request->get_param('slug'));
        $title = sanitize_text_field((string) $request->get_param('title'));
        if ($slug === '' || $title === '') {
            return new WP_Error('invalid_term', 'slug and title are required.', array('status' => 400));
        }
        $meta = $request->get_param('meta');
        if ($meta !== null && !is_array($meta)) {
            return new WP_Error('invalid_meta', 'meta must be an object of glossary fields.', array('status' => 400));
        }
        $fields = RequestDesk_Glossary::fields();
        $unknown = array_diff(array_keys((array) $meta), array_keys($fields));
        if (!empty($unknown)) {
            return new WP_Error('unknown_meta', 'Unknown glossary fields: ' . implode(', ', $unknown), array('status' => 400));
        }

        // Statuses named explicitly: with no logged-in user, 'any' drops a
        // draft from a by-name lookup and an update becomes a duplicate.
        $existing = get_posts(array(
            'post_type'   => RequestDesk_Glossary::POST_TYPE,
            'name'        => $slug,
            'post_status' => array('publish', 'draft', 'pending', 'private', 'future'),
            'numberposts' => 1,
        ));
        $final_status = $request->get_param('status') ?: ($existing ? $existing[0]->post_status : 'draft');

        $changes = array();
        $merged = array();
        foreach ((array) $meta as $k => $v) {
            $old = $existing ? RequestDesk_Glossary::get($existing[0]->ID, $k) : '';
            $new = RequestDesk_Glossary::sanitize_value($fields[$k], $v);
            if ($old !== $new) {
                $changes[$k] = array('from' => $old, 'to' => $new);
            }
            $merged[$k] = $new;
        }
        if (!$existing) {
            $changes['_created'] = array('from' => null, 'to' => $slug);
        } else {
            if ($existing[0]->post_title !== $title) {
                $changes['_title'] = array('from' => $existing[0]->post_title, 'to' => $title);
            }
            if ($existing[0]->post_status !== $final_status) {
                $changes['_status'] = array('from' => $existing[0]->post_status, 'to' => $final_status);
            }
        }
        foreach (array('content' => 'post_content', 'excerpt' => 'post_excerpt') as $param => $col) {
            if ($request->get_param($param) === null) {
                continue;
            }
            $new = $param === 'content' ? trim(wp_kses_post((string) $request->get_param($param))) : trim(sanitize_textarea_field((string) $request->get_param($param)));
            $old = $existing ? trim((string) $existing[0]->$col) : '';
            if ($new !== $old) {
                $changes['_' . $param] = array('from' => $old, 'to' => $new);
            }
        }
        $topic = $request->get_param('topic');
        if ($request->get_param('dry_run')) {
            return rest_ensure_response(array('success' => true, 'dry_run' => true, 'action' => $existing ? 'update' : 'create', 'changes' => $changes, 'topic' => $topic));
        }

        $postarr = array(
            'post_type'   => RequestDesk_Glossary::POST_TYPE,
            'post_title'  => $title,
            'post_name'   => $slug,
            'post_status' => $final_status,
        );
        if ($request->get_param('content') !== null) {
            $postarr['post_content'] = wp_kses_post((string) $request->get_param('content'));
        }
        if ($request->get_param('excerpt') !== null) {
            $postarr['post_excerpt'] = sanitize_textarea_field((string) $request->get_param('excerpt'));
        }
        if ($existing) {
            $postarr['ID'] = $existing[0]->ID;
            $post_id = wp_update_post(wp_slash($postarr), true);
        } else {
            $post_id = wp_insert_post(wp_slash($postarr), true);
        }
        if (is_wp_error($post_id)) {
            return new WP_Error('glossary_save_failed', $post_id->get_error_message(), array('status' => 500));
        }
        if (!empty($meta)) {
            RequestDesk_Glossary::save_values($post_id, $meta);
        }
        if ($topic !== null && $topic !== '') {
            try {
                $this->set_terms_by_name($post_id, RequestDesk_Glossary::TAXONOMY, array($topic));
            } catch (Exception $e) {
                return new WP_Error('glossary_topic_failed', $e->getMessage(), array('status' => 500));
            }
        }

        $post = get_post($post_id);
        $mismatch = array();
        foreach ($merged as $k => $v) {
            if (RequestDesk_Glossary::get($post_id, $k) !== $v) {
                $mismatch[] = $k;
            }
        }
        if ($post->post_name !== $slug) {
            $mismatch[] = '_slug (saved as ' . $post->post_name . ')';
        }
        return rest_ensure_response(array(
            'success'  => empty($mismatch),
            'dry_run'  => false,
            'changes'  => $changes,
            'mismatch' => $mismatch,
            'action'   => $existing ? 'updated' : 'created',
            'post_id'  => $post_id,
            'term'     => RequestDesk_Glossary::format_for_api($post),
        ));
    }

    /**
     * Verify API key for authentication
     */
    /**
     * Assign terms by name or slug, creating missing ones. Returns the ids set.
     * Replaces the post's terms in that taxonomy, like wp_set_post_categories.
     */
    private function set_terms_by_name($post_id, $taxonomy, $names) {
        $ids = array();
        foreach ($names as $name) {
            $name = sanitize_text_field((string) $name);
            if ($name === '') {
                continue;
            }
            $term = get_term_by('slug', sanitize_title($name), $taxonomy) ?: get_term_by('name', $name, $taxonomy);
            if (!$term) {
                $created = wp_insert_term($name, $taxonomy);
                if (is_wp_error($created)) {
                    throw new Exception("Could not create term '$name' in $taxonomy: " . $created->get_error_message());
                }
                $ids[] = (int) $created['term_id'];
            } else {
                $ids[] = (int) $term->term_id;
            }
        }
        $result = wp_set_object_terms($post_id, $ids, $taxonomy);
        if (is_wp_error($result)) {
            throw new Exception("Could not set $taxonomy terms: " . $result->get_error_message());
        }
        return $ids;
    }

    public function verify_api_key($request) {
        $settings = get_option('requestdesk_settings', array());
        $api_key = $settings['api_key'] ?? '';

        if (empty($api_key)) {
            return new WP_Error(
                'no_api_key',
                'RequestDesk API key not configured',
                array('status' => 401)
            );
        }

        $provided_key = $request->get_header('X-RequestDesk-API-Key');
        // Header only. A key in the query string lands in access logs and Referer.

        if (empty($provided_key) || !hash_equals((string) $api_key, (string) $provided_key)) {
            return new WP_Error(
                'invalid_api_key',
                'Invalid API key',
                array('status' => 401)
            );
        }

        return true;
    }

    /**
     * Log sync activity
     */
    private function log_sync($operation, $count, $status, $error_message = '', $ticket_id = '', $post_id = null, $agent_id = '') {
        global $wpdb;

        $table_name = $wpdb->prefix . 'requestdesk_sync_log';

        $wpdb->insert(
            $table_name,
            array(
                'ticket_id' => $ticket_id ?: 'N/A',
                'post_id' => $post_id ?: 0,
                'agent_id' => $agent_id ?: 'N/A',
                'sync_status' => $status,
                'sync_date' => current_time('mysql'),
                'error_message' => $error_message
            ),
            array('%s', '%d', '%s', '%s', '%s', '%s')
        );

        // Also log to WordPress error log if debug mode is enabled
        $settings = get_option('requestdesk_settings', array());
        if ($settings['debug_mode'] ?? false) {
            error_log("RequestDesk Sync - $operation: $count items, status: $status" .
                     ($error_message ? ", error: $error_message" : ""));
        }
    }
}