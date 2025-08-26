<?php
/**
 * Plugin Name: Elementor GSAP Video Background Manager
 * Description: Add GSAP scroll-controlled background videos to Elementor sections via CSS classes.
 * Version: 1.7
 * Author: Your Name
 */

if (!defined('ABSPATH')) exit;

// Enqueue GSAP + ScrollTrigger
function egvb_enqueue_assets() {
    wp_enqueue_script('gsap', 'https://unpkg.com/gsap@3/dist/gsap.min.js', array(), null, true);
    wp_enqueue_script('scrolltrigger', 'https://unpkg.com/gsap@3/dist/ScrollTrigger.min.js', array('gsap'), null, true);
}

add_action('wp_enqueue_scripts', function() {
    wp_enqueue_script('egvb-frontend', plugin_dir_url(__FILE__) . 'script.js', ['gsap', 'scrolltrigger'], null, true);
});


add_action('wp_enqueue_scripts', 'egvb_enqueue_assets');

// Admin menu
add_action('admin_menu', function() {
    add_menu_page(
        'GSAP Video Backgrounds',
        'GSAP Videos',
        'manage_options',
        'gsap-video-backgrounds',
        'egvb_settings_page',
        'dashicons-video-alt3',
        60
    );
});

// Register settings
add_action('admin_init', function() {
    register_setting('egvb_settings_group', 'egvb_videos');
});

// Admin settings page
function egvb_settings_page() {
    $videos = get_option('egvb_videos', []);
    ?>
    <div class="wrap">
        <h1>GSAP Video Backgrounds</h1>
        <form method="post" action="options.php">
            <?php settings_fields('egvb_settings_group'); ?>
            <table class="form-table" id="egvb_videos_table">
                <tr>
                    <th>Video</th>
                    <th>CSS Class</th>
                    <th>Action</th>
                </tr>
                <?php if (!empty($videos)) : ?>
                    <?php foreach ($videos as $index => $video) : ?>
                        <tr>
                            <td>
                                <input type="text" name="egvb_videos[<?php echo $index; ?>][url]" value="<?php echo esc_attr($video['url']); ?>" class="regular-text video-url" placeholder="Video URL">
                                <button type="button" class="button upload-video">Upload</button>
                            </td>
                            <td>
                                <input type="text" name="egvb_videos[<?php echo $index; ?>][class]" value="<?php echo esc_attr($video['class']); ?>" class="regular-text" placeholder="CSS class">
                            </td>
                            <td>
                                <button type="button" class="button remove-video">Remove</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
            <p><button type="button" class="button" id="add_video">Add Video</button></p>
            <?php submit_button(); ?>
        </form>
    </div>
    <script>
    jQuery(document).ready(function($){
        // Initialize counter for new rows
        let videoIndex = <?php echo !empty($videos) ? count($videos) : 0; ?>;

        // Media uploader
        function mediaUploader(input) {
            var frame = wp.media({
                title: 'Select Video',
                button: { text: 'Use This Video' },
                multiple: false
            });

            frame.on('select', function() {
                var attachment = frame.state().get('selection').first().toJSON();
                input.val(attachment.url);
            });

            frame.open();
        }

        // Upload button click
        $('#egvb_videos_table').on('click', '.upload-video', function(e){
            e.preventDefault();
            var input = $(this).siblings('.video-url');
            mediaUploader(input);
        });

        // Add row
        $('#add_video').on('click', function(){
            var row = `
            <tr>
                <td>
                    <input type="text" name="egvb_videos[${videoIndex}][url]" class="regular-text video-url" placeholder="Video URL">
                    <button type="button" class="button upload-video">Upload</button>
                </td>
                <td>
                    <input type="text" name="egvb_videos[${videoIndex}][class]" class="regular-text" placeholder="CSS class">
                </td>
                <td>
                    <button type="button" class="button remove-video">Remove</button>
                </td>
            </tr>`;
            $('#egvb_videos_table').append(row);
            videoIndex++; // increment counter
        });

        // Remove row
        $('#egvb_videos_table').on('click', '.remove-video', function(){
            $(this).closest('tr').remove();
        });
    });
    </script>
    <?php
}

// Frontend JS
add_action('wp_footer', function() {
    $videos = get_option('egvb_videos', []);
    if(empty($videos)) return;
    ?>
    <script>
    document.addEventListener("DOMContentLoaded", function() {
        gsap.registerPlugin(ScrollTrigger);
        <?php foreach($videos as $video):
            $url = esc_url($video['url']);
            $class = esc_js($video['class']);
        ?>
        const sections_<?php echo $class; ?> = document.querySelectorAll(".<?php echo $class; ?>");
        sections_<?php echo $class; ?>.forEach(section => {
            let video = document.createElement('video');
            video.src = "<?php echo $url; ?>";
            video.muted = true;
            video.playsInline = true;
            video.style.position = 'fixed';
            video.style.top = '0';
            video.style.left = '0';
            video.style.width = '100%';
            video.style.height = '100%';
            video.style.objectFit = 'cover';
            video.style.zIndex = '-1';
            video.style.pointerEvents = 'none';
            document.body.prepend(video);

            video.addEventListener('loadedmetadata', () => {
                gsap.timeline({
                    scrollTrigger: {
                        trigger: document.body,
                        start: "top top",
                        end: "bottom bottom",
                        scrub: true
                    }
                }).fromTo(video, {currentTime: 0}, {currentTime: video.duration, ease: "none"});
            });

            document.documentElement.addEventListener('touchstart', function() {
                video.play();
                video.pause();
            }, { once: true });
        });
        <?php endforeach; ?>
    });
    </script>
    <?php
});

// Enqueue WP media scripts
add_action('admin_enqueue_scripts', function() {
    wp_enqueue_media();
});
