<?php
/**
 * Form Renderer - Shortcode and Block
 */

defined('ABSPATH') || exit;

class MRF_Render {
    
    public static function register_shortcode() {
        add_shortcode('mrf', [__CLASS__, 'render_shortcode']);
    }
    
    public static function render_shortcode($atts) {
        $atts = shortcode_atts([
            'id' => 0,
            'ajax' => 'true',
        ], $atts);
        
        $form_id = intval($atts['id']);
        if (!$form_id) {
            return '';
        }
        
        require_once MRF_PLUGIN_DIR . 'includes/class-mrf-repository.php';
        $repository = new MRF_Repository();
        $form = $repository->get_form($form_id);
        
        if (!$form || $form['status'] !== 'published') {
            return '<p>' . __('Form not available', 'my-rocket-forms') . '</p>';
        }
        
        wp_enqueue_style('mrf-frontend');
        wp_enqueue_script('mrf-frontend');
        
        $nonce = wp_create_nonce('mrf_submit_' . $form_id);
        
        ob_start();
        ?>
        <div 
            class="mrf-form-wrapper" 
            data-form-id="<?php echo esc_attr($form_id); ?>"
            data-nonce="<?php echo esc_attr($nonce); ?>"
            data-ajax="<?php echo esc_attr($atts['ajax']); ?>"
        >
            <?php echo self::render_form($form); ?>
        </div>
        <?php
        
        return ob_get_clean();
    }
    
    private static function render_form($form) {
        $schema = $form['schema'] ?? [];
        
        if (empty($schema['fields'])) {
            return '<p>' . __('Form has no fields', 'my-rocket-forms') . '</p>';
        }
        
        ob_start();
        ?>
        <form class="mrf-form" method="post">
            <?php wp_nonce_field('mrf_submit_' . $form['id'], '_mrf_nonce'); ?>
            
            <?php foreach ($schema['fields'] as $field): ?>
                <div class="mrf-field mrf-field-<?php echo esc_attr($field['type']); ?>" data-field-id="<?php echo esc_attr($field['id']); ?>">
                    <?php echo self::render_field($field); ?>
                </div>
            <?php endforeach; ?>
            
            <div class="mrf-submit-wrapper">
                <button type="submit" class="mrf-submit-button">
                    <?php echo esc_html($schema['settings']['submitButtonText'] ?? __('Submit', 'my-rocket-forms')); ?>
                </button>
            </div>
            
            <div class="mrf-messages" role="alert"></div>
        </form>
        <?php
        
        return ob_get_clean();
    }
    
    private static function render_field($field) {
        $type = $field['type'];
        $id = $field['id'];
        $label = $field['label'] ?? '';
        $required = !empty($field['required']);
        $placeholder = $field['placeholder'] ?? '';
        $description = $field['description'] ?? '';
        
        ob_start();
        
        if ($label) {
            ?>
            <label for="mrf-field-<?php echo esc_attr($id); ?>" class="mrf-field-label">
                <?php echo esc_html($label); ?>
                <?php if ($required): ?>
                    <span class="mrf-required">*</span>
                <?php endif; ?>
            </label>
            <?php
        }
        
        switch ($type) {
            case 'text':
            case 'email':
            case 'tel':
            case 'number':
            case 'url':
                ?>
                <input 
                    type="<?php echo esc_attr($type); ?>" 
                    id="mrf-field-<?php echo esc_attr($id); ?>"
                    name="<?php echo esc_attr($id); ?>"
                    class="mrf-input"
                    placeholder="<?php echo esc_attr($placeholder); ?>"
                    <?php echo $required ? 'required' : ''; ?>
                />
                <?php
                break;
                
            case 'textarea':
                ?>
                <textarea 
                    id="mrf-field-<?php echo esc_attr($id); ?>"
                    name="<?php echo esc_attr($id); ?>"
                    class="mrf-textarea"
                    placeholder="<?php echo esc_attr($placeholder); ?>"
                    rows="<?php echo esc_attr($field['rows'] ?? 5); ?>"
                    <?php echo $required ? 'required' : ''; ?>
                ></textarea>
                <?php
                break;
                
            case 'select':
                ?>
                <select 
                    id="mrf-field-<?php echo esc_attr($id); ?>"
                    name="<?php echo esc_attr($id); ?>"
                    class="mrf-select"
                    <?php echo $required ? 'required' : ''; ?>
                >
                    <option value=""><?php echo esc_html($placeholder ?: __('Select...', 'my-rocket-forms')); ?></option>
                    <?php foreach ($field['options'] ?? [] as $option): ?>
                        <option value="<?php echo esc_attr($option['value']); ?>">
                            <?php echo esc_html($option['label']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php
                break;
                
            case 'checkbox':
                if (!empty($field['options'])) {
                    // Multiple checkboxes
                    foreach ($field['options'] as $idx => $option) {
                        ?>
                        <label class="mrf-checkbox-label">
                            <input 
                                type="checkbox" 
                                name="<?php echo esc_attr($id); ?>[]"
                                value="<?php echo esc_attr($option['value']); ?>"
                                class="mrf-checkbox"
                            />
                            <span><?php echo esc_html($option['label']); ?></span>
                        </label>
                        <?php
                    }
                } else {
                    // Single checkbox
                    ?>
                    <label class="mrf-checkbox-label">
                        <input 
                            type="checkbox" 
                            name="<?php echo esc_attr($id); ?>"
                            value="1"
                            class="mrf-checkbox"
                            <?php echo $required ? 'required' : ''; ?>
                        />
                        <span><?php echo esc_html($label); ?></span>
                    </label>
                    <?php
                }
                break;
                
            case 'radio':
                foreach ($field['options'] ?? [] as $option) {
                    ?>
                    <label class="mrf-radio-label">
                        <input 
                            type="radio" 
                            name="<?php echo esc_attr($id); ?>"
                            value="<?php echo esc_attr($option['value']); ?>"
                            class="mrf-radio"
                            <?php echo $required ? 'required' : ''; ?>
                        />
                        <span><?php echo esc_html($option['label']); ?></span>
                    </label>
                    <?php
                }
                break;
                
            case 'file':
                ?>
                <input 
                    type="file" 
                    id="mrf-field-<?php echo esc_attr($id); ?>"
                    name="<?php echo esc_attr($id); ?>"
                    class="mrf-file"
                    <?php echo $required ? 'required' : ''; ?>
                    <?php if (!empty($field['accept'])): ?>
                        accept="<?php echo esc_attr($field['accept']); ?>"
                    <?php endif; ?>
                />
                <?php
                break;
        }
        
        if ($description) {
            ?>
            <p class="mrf-field-description"><?php echo esc_html($description); ?></p>
            <?php
        }
        
        return ob_get_clean();
    }
}