<?php
namespace UniversalElementorSuite\Widgets;

use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use UniversalElementorSuite\Universal_Widget_Base;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Editorial Bento Grid: a flexible, responsive, native Elementor content widget.
 */
class Universal_Editorial_Bento_Widget extends Universal_Widget_Base {

    public function get_name() {
        return 'uas_editorial_bento';
    }

    public function get_title() {
        return esc_html__('شبکه بنتو حرفه‌ای (Editorial Bento)', 'universal-elementor-suite');
    }

    public function get_icon() {
        return 'eicon-container';
    }

    public function get_categories() {
        return ['universal-addon-suite', 'general'];
    }

    public function get_keywords() {
        return ['bento', 'services', 'features', 'editorial', 'cards', 'خدمات', 'ویژگی', 'بنتو'];
    }

    public function get_style_depends() {
        return ['uas-editorial-bento', 'uas-elementor-compat'];
    }

    protected function register_controls() {
        $this->start_controls_section('section_heading', [
            'label' => esc_html__('محتوای سربرگ', 'universal-elementor-suite'),
            'tab' => Controls_Manager::TAB_CONTENT,
        ]);

        $this->add_control('eyebrow', [
            'label' => esc_html__('متن بالانویس', 'universal-elementor-suite'),
            'type' => Controls_Manager::TEXT,
            'default' => esc_html__('راهکارهای ما', 'universal-elementor-suite'),
            'dynamic' => ['active' => true],
        ]);

        $this->add_control('heading', [
            'label' => esc_html__('عنوان اصلی', 'universal-elementor-suite'),
            'type' => Controls_Manager::TEXT,
            'default' => esc_html__('تجربه‌ای کامل برای رشد کسب‌وکار شما', 'universal-elementor-suite'),
            'dynamic' => ['active' => true],
            'label_block' => true,
        ]);

        $this->add_control('description', [
            'label' => esc_html__('توضیحات', 'universal-elementor-suite'),
            'type' => Controls_Manager::TEXTAREA,
            'default' => esc_html__('مجموعه‌ای از خدمات و قابلیت‌ها که متناسب با نیاز واقعی شما طراحی شده‌اند.', 'universal-elementor-suite'),
            'dynamic' => ['active' => true],
        ]);

        $this->add_control('heading_tag', [
            'label' => esc_html__('تگ عنوان', 'universal-elementor-suite'),
            'type' => Controls_Manager::SELECT,
            'default' => 'h2',
            'options' => ['h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'div' => 'DIV'],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_items', [
            'label' => esc_html__('کارت‌ها و آیتم‌ها', 'universal-elementor-suite'),
            'tab' => Controls_Manager::TAB_CONTENT,
        ]);

        $repeater = new Repeater();
        $repeater->add_control('icon', [
            'label' => esc_html__('آیکون', 'universal-elementor-suite'),
            'type' => Controls_Manager::ICONS,
            'default' => ['value' => 'fas fa-layer-group', 'library' => 'fa-solid'],
        ]);
        $repeater->add_control('item_title', [
            'label' => esc_html__('عنوان کارت', 'universal-elementor-suite'),
            'type' => Controls_Manager::TEXT,
            'default' => esc_html__('طراحی و توسعه اختصاصی', 'universal-elementor-suite'),
            'label_block' => true,
            'dynamic' => ['active' => true],
        ]);
        $repeater->add_control('item_text', [
            'label' => esc_html__('توضیحات کارت', 'universal-elementor-suite'),
            'type' => Controls_Manager::TEXTAREA,
            'default' => esc_html__('راهکارهای منعطف، سریع و قابل توسعه برای نیازهای امروز و فردای شما.', 'universal-elementor-suite'),
            'dynamic' => ['active' => true],
        ]);
        $repeater->add_control('link', [
            'label' => esc_html__('پیوند کارت', 'universal-elementor-suite'),
            'type' => Controls_Manager::URL,
            'dynamic' => ['active' => true],
            'options' => ['url', 'is_external', 'nofollow'],
        ]);
        $this->add_control('items', [
            'label' => esc_html__('فهرست کارت‌ها', 'universal-elementor-suite'),
            'type' => Controls_Manager::REPEATER,
            'fields' => $repeater->get_controls(),
            'default' => [
                ['item_title' => esc_html__('استراتژی و مشاوره', 'universal-elementor-suite'), 'item_text' => esc_html__('تحلیل نیازها و تدوین نقشه راه روشن برای دستیابی به اهداف.', 'universal-elementor-suite')],
                ['item_title' => esc_html__('طراحی تجربه دیجیتال', 'universal-elementor-suite'), 'item_text' => esc_html__('رابط‌های کاربری زیبا، دسترس‌پذیر و سازگار با همه دستگاه‌ها.', 'universal-elementor-suite')],
                ['item_title' => esc_html__('توسعه و یکپارچه‌سازی', 'universal-elementor-suite'), 'item_text' => esc_html__('پیاده‌سازی فنی بر پایه فناوری‌های استاندارد و قابل نگهداری.', 'universal-elementor-suite')],
            ],
            'title_field' => '{{{ item_title }}}',
        ]);

        $this->add_responsive_control('columns', [
            'label' => esc_html__('تعداد ستون‌ها', 'universal-elementor-suite'),
            'type' => Controls_Manager::SELECT,
            'default' => '3',
            'tablet_default' => '2',
            'mobile_default' => '1',
            'options' => ['1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴'],
            'selectors' => ['{{WRAPPER}} .uas-editorial-bento__grid' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));'],
        ]);

        $this->add_responsive_control('card_gap', [
            'label' => esc_html__('فاصله کارت‌ها', 'universal-elementor-suite'),
            'type' => Controls_Manager::SLIDER,
            'size_units' => ['px', 'rem'],
            'range' => ['px' => ['min' => 0, 'max' => 64], 'rem' => ['min' => 0, 'max' => 4, 'step' => .1]],
            'default' => ['unit' => 'px', 'size' => 20],
            'selectors' => ['{{WRAPPER}} .uas-editorial-bento__grid' => 'gap: {{SIZE}}{{UNIT}};'],
        ]);

        $this->end_controls_section();

        $this->start_controls_section('section_style', [
            'label' => esc_html__('استایل و رنگ‌بندی', 'universal-elementor-suite'),
            'tab' => Controls_Manager::TAB_STYLE,
        ]);

        $this->add_control('accent_color', [
            'label' => esc_html__('رنگ شاخص', 'universal-elementor-suite'),
            'type' => Controls_Manager::COLOR,
            'default' => '#D4AF37',
            'selectors' => [
                '{{WRAPPER}} .uas-editorial-bento' => '--uas-bento-accent: {{VALUE}};',
                '{{WRAPPER}} .uas-editorial-bento__icon' => 'color: {{VALUE}};',
            ],
        ]);
        $this->add_control('card_background', [
            'label' => esc_html__('پس‌زمینه کارت', 'universal-elementor-suite'),
            'type' => Controls_Manager::COLOR,
            'default' => '#111827',
            'selectors' => ['{{WRAPPER}} .uas-editorial-bento__card' => 'background-color: {{VALUE}};'],
        ]);
        $this->add_control('card_border_color', [
            'label' => esc_html__('رنگ کادر کارت', 'universal-elementor-suite'),
            'type' => Controls_Manager::COLOR,
            'default' => '#293449',
            'selectors' => ['{{WRAPPER}} .uas-editorial-bento__card' => 'border-color: {{VALUE}};'],
        ]);
        $this->add_control('heading_color', [
            'label' => esc_html__('رنگ عنوان‌ها', 'universal-elementor-suite'),
            'type' => Controls_Manager::COLOR,
            'default' => '#F8FAFC',
            'selectors' => ['{{WRAPPER}} .uas-editorial-bento__heading, {{WRAPPER}} .uas-editorial-bento__card-title' => 'color: {{VALUE}};'],
        ]);
        $this->add_control('body_color', [
            'label' => esc_html__('رنگ توضیحات', 'universal-elementor-suite'),
            'type' => Controls_Manager::COLOR,
            'default' => '#CBD5E1',
            'selectors' => ['{{WRAPPER}} .uas-editorial-bento__description, {{WRAPPER}} .uas-editorial-bento__card-text' => 'color: {{VALUE}};'],
        ]);
        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name' => 'heading_typography',
            'label' => esc_html__('تایپوگرافی عنوان اصلی', 'universal-elementor-suite'),
            'selector' => '{{WRAPPER}} .uas-editorial-bento__heading',
        ]);
        $this->add_group_control(Group_Control_Typography::get_type(), [
            'name' => 'card_title_typography',
            'label' => esc_html__('تایپوگرافی عنوان کارت', 'universal-elementor-suite'),
            'selector' => '{{WRAPPER}} .uas-editorial-bento__card-title',
        ]);
        $this->add_responsive_control('card_radius', [
            'label' => esc_html__('گردی گوشه کارت', 'universal-elementor-suite'),
            'type' => Controls_Manager::SLIDER,
            'size_units' => ['px', 'rem'],
            'range' => ['px' => ['min' => 0, 'max' => 48], 'rem' => ['min' => 0, 'max' => 3, 'step' => .1]],
            'default' => ['unit' => 'px', 'size' => 22],
            'selectors' => ['{{WRAPPER}} .uas-editorial-bento__card' => 'border-radius: {{SIZE}}{{UNIT}};'],
        ]);

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $heading_tag = isset($settings['heading_tag']) && in_array($settings['heading_tag'], ['h2', 'h3', 'h4', 'div'], true) ? $settings['heading_tag'] : 'h2';
        $items = !empty($settings['items']) && is_array($settings['items']) ? $settings['items'] : [];
        ?>
        <section class="uas-editorial-bento" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
            <?php if (!empty($settings['eyebrow']) || !empty($settings['heading']) || !empty($settings['description'])) : ?>
                <header class="uas-editorial-bento__header">
                    <?php if (!empty($settings['eyebrow'])) : ?>
                        <p class="uas-editorial-bento__eyebrow"><?php echo esc_html($settings['eyebrow']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($settings['heading'])) : ?>
                        <<?php echo tag_escape($heading_tag); ?> class="uas-editorial-bento__heading"><?php echo esc_html($settings['heading']); ?></<?php echo tag_escape($heading_tag); ?>>
                    <?php endif; ?>
                    <?php if (!empty($settings['description'])) : ?>
                        <p class="uas-editorial-bento__description"><?php echo esc_html($settings['description']); ?></p>
                    <?php endif; ?>
                </header>
            <?php endif; ?>

            <?php if ($items) : ?>
                <div class="uas-editorial-bento__grid">
                    <?php foreach ($items as $item) :
                        $url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                        $is_external = !empty($item['link']['is_external']);
                        $nofollow = !empty($item['link']['nofollow']);
                        $rel = [];
                        if ($is_external) { $rel[] = 'noopener'; $rel[] = 'noreferrer'; }
                        if ($nofollow) { $rel[] = 'nofollow'; }
                    ?>
                        <article class="uas-editorial-bento__card">
                            <?php if (!empty($item['icon']['value']) && class_exists('\\Elementor\\Icons_Manager')) : ?>
                                <span class="uas-editorial-bento__icon" aria-hidden="true"><?php \\Elementor\\Icons_Manager::render_icon($item['icon'], ['aria-hidden' => 'true']); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($item['item_title'])) : ?>
                                <h3 class="uas-editorial-bento__card-title"><?php echo esc_html($item['item_title']); ?></h3>
                            <?php endif; ?>
                            <?php if (!empty($item['item_text'])) : ?>
                                <p class="uas-editorial-bento__card-text"><?php echo esc_html($item['item_text']); ?></p>
                            <?php endif; ?>
                            <?php if ($url) : ?>
                                <a class="uas-editorial-bento__link" href="<?php echo esc_url($url); ?>"<?php echo $is_external ? ' target="_blank"' : ''; ?><?php echo $rel ? ' rel="' . esc_attr(implode(' ', $rel)) . '"' : ''; ?>>
                                    <span><?php echo esc_html__('مشاهده جزئیات', 'universal-elementor-suite'); ?></span><span aria-hidden="true">←</span>
                                </a>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
        <?php
    }
}
