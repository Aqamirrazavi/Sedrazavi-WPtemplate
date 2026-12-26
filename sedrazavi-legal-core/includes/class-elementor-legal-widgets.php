<?php
/**
 * Native Elementor widgets for the SedRazavi legal design system.
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('\Elementor\Widget_Base')) { return; }

abstract class SRLC_Elementor_Legal_Widget_Base extends \Elementor\Widget_Base {
    public function get_categories() { return ['sedrazavi-legal']; }
    public function get_style_depends() { return ['srlc-elementor-legal-widgets']; }
    protected function register_style_section($id = 'style_section') {
        $this->start_controls_section($id, ['label'=>esc_html__('نمایش و رنگ‌بندی','sedrazavi-legal-core'),'tab'=>\Elementor\Controls_Manager::TAB_STYLE]);
        $this->add_control('accent_color',['label'=>esc_html__('رنگ تأکیدی','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::COLOR,'default'=>'#92713a','selectors'=>['{{WRAPPER}} .srlc-legal-widget'=>'--srlc-accent: {{VALUE}};']]);
        $this->end_controls_section();
    }
}

final class SRLC_Elementor_Attorney_Profile_Widget extends SRLC_Elementor_Legal_Widget_Base {
    public function get_name(){return 'srlc_attorney_profile';}
    public function get_title(){return esc_html__('پروفایل وکیل','sedrazavi-legal-core');}
    public function get_icon(){return 'eicon-person';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>esc_html__('اطلاعات وکیل','sedrazavi-legal-core')]);
        $this->add_control('name',['label'=>esc_html__('نام وکیل','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>get_theme_mod('sr_legal_attorney_name',''),'label_block'=>true,'dynamic'=>['active'=>true]]);
        $this->add_control('license',['label'=>esc_html__('شماره پروانه','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>get_theme_mod('sr_legal_license_number',''),'dynamic'=>['active'=>true]]);
        $this->add_control('bar',['label'=>esc_html__('کانون وکلا','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>get_theme_mod('sr_legal_bar_association','')]);
        $this->add_control('description',['label'=>esc_html__('معرفی کوتاه','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXTAREA,'rows'=>4]);
        $this->add_control('image',['label'=>esc_html__('تصویر پروفایل','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::MEDIA]);
        $this->end_controls_section();
        $this->register_style_section();
    }
    protected function render(){
        $s=$this->get_settings_for_display();
        echo '<article class="srlc-legal-widget srlc-attorney-profile">';
        if(!empty($s['image']['url'])) echo '<img class="srlc-attorney-profile__image" src="'.esc_url($s['image']['url']).'" alt="'.esc_attr($s['name']??'').'" loading="lazy">';
        echo '<div><h3>'.esc_html($s['name']??'').'</h3>';
        if(!empty($s['license'])) echo '<p>'.esc_html__('شماره پروانه:','sedrazavi-legal-core').' <bdi dir="ltr">'.esc_html($s['license']).'</bdi></p>';
        if(!empty($s['bar'])) echo '<p>'.esc_html($s['bar']).'</p>';
        if(!empty($s['description'])) echo '<p>'.esc_html($s['description']).'</p>';
        echo '</div></article>';
    }
}

final class SRLC_Elementor_Expertise_Grid_Widget extends SRLC_Elementor_Legal_Widget_Base {
    public function get_name(){return 'srlc_expertise_grid';}
    public function get_title(){return esc_html__('شبکه حوزه‌های تخصصی','sedrazavi-legal-core');}
    public function get_icon(){return 'eicon-posts-grid';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>esc_html__('محتوا','sedrazavi-legal-core')]);
        $this->add_control('heading',['label'=>esc_html__('عنوان','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>esc_html__('حوزه‌های تخصصی','sedrazavi-legal-core'),'label_block'=>true]);
        $this->add_responsive_control('columns',['label'=>esc_html__('ستون‌ها','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::SELECT,'default'=>'3','tablet_default'=>'2','mobile_default'=>'1','options'=>['1'=>'1','2'=>'2','3'=>'3','4'=>'4'],'selectors'=>['{{WRAPPER}} .srlc-expertise-grid'=>'grid-template-columns:repeat({{VALUE}},minmax(0,1fr));']]);
        $this->add_control('limit',['label'=>esc_html__('حداکثر حوزه‌ها','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::NUMBER,'min'=>1,'max'=>57,'default'=>12]);
        $this->add_control('show_count',['label'=>esc_html__('نمایش تعداد خدمات','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->add_control('show_description',['label'=>esc_html__('نمایش توضیحات','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::SWITCHER,'default'=>'yes']);
        $this->end_controls_section();
        $this->register_style_section();
    }
    protected function render(){
        $s=$this->get_settings_for_display();
        $terms=get_terms(['taxonomy'=>'sr_legal_expertise','hide_empty'=>false,'number'=>max(1,min(57,(int)($s['limit']??12)))]);
        if(is_wp_error($terms)||empty($terms)) return;
        echo '<section class="srlc-legal-widget"><h2>'.esc_html($s['heading']??'').'</h2><div class="srlc-expertise-grid">';
        foreach($terms as $term){
            $url=get_term_link($term);
            if(is_wp_error($url)) continue;
            echo '<article><h3><a href="'.esc_url($url).'">'.esc_html($term->name).'</a></h3>';
            if('yes'===($s['show_description']??'yes')&&!empty($term->description)) echo '<p>'.esc_html(wp_trim_words(wp_strip_all_tags($term->description),18)).'</p>';
            if('yes'===($s['show_count']??'yes')) echo '<span>'.esc_html(number_format_i18n((int)$term->count)).' '.esc_html__('خدمت','sedrazavi-legal-core').'</span>';
            echo '</article>';
        }
        echo '</div></section>';
    }
}

final class SRLC_Elementor_Legal_FAQ_Widget extends SRLC_Elementor_Legal_Widget_Base {
    public function get_name(){return 'srlc_legal_faq';}
    public function get_title(){return esc_html__('پرسش‌های متداول حقوقی','sedrazavi-legal-core');}
    public function get_icon(){return 'eicon-accordion';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>esc_html__('پرسش‌ها','sedrazavi-legal-core')]);
        $this->add_control('heading',['label'=>esc_html__('عنوان بخش','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>esc_html__('پرسش‌های متداول','sedrazavi-legal-core')]);
        $repeater=new \Elementor\Repeater();
        $repeater->add_control('question',['label'=>esc_html__('پرسش','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>esc_html__('پرسش جدید','sedrazavi-legal-core'),'label_block'=>true]);
        $repeater->add_control('answer',['label'=>esc_html__('پاسخ','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXTAREA,'rows'=>4]);
        $this->add_control('items',['label'=>esc_html__('فهرست پرسش‌ها','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::REPEATER,'fields'=>$repeater->get_controls(),'default'=>[],'title_field'=>'{{{ question }}}']);
        $this->end_controls_section();
        $this->register_style_section();
    }
    protected function render(){
        $s=$this->get_settings_for_display();
        echo '<section class="srlc-legal-widget srlc-legal-faq"><h2>'.esc_html($s['heading']??'').'</h2>';
        foreach(($s['items']??[]) as $item){
            if(empty($item['question'])||empty($item['answer'])) continue;
            echo '<details><summary>'.esc_html($item['question']).'</summary><div>'.wp_kses_post(wpautop($item['answer'])).'</div></details>';
        }
        echo '</section>';
    }
}

final class SRLC_Elementor_Consultation_CTA_Widget extends SRLC_Elementor_Legal_Widget_Base {
    public function get_name(){return 'srlc_consultation_cta';}
    public function get_title(){return esc_html__('دعوت به مشاوره حقوقی','sedrazavi-legal-core');}
    public function get_icon(){return 'eicon-call-to-action';}
    protected function register_controls(){
        $this->start_controls_section('content',['label'=>esc_html__('محتوا و پیوند','sedrazavi-legal-core')]);
        $this->add_control('heading',['label'=>esc_html__('عنوان','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>esc_html__('برای بررسی موضوع حقوقی خود اقدام کنید.','sedrazavi-legal-core'),'label_block'=>true]);
        $this->add_control('description',['label'=>esc_html__('توضیح','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXTAREA,'default'=>esc_html__('درخواست خود را ثبت کنید تا امکان هماهنگی جلسه بررسی شود.','sedrazavi-legal-core')]);
        $this->add_control('button_text',['label'=>esc_html__('متن دکمه','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::TEXT,'default'=>esc_html__('درخواست مشاوره','sedrazavi-legal-core')]);
        $this->add_control('button_link',['label'=>esc_html__('پیوند','sedrazavi-legal-core'),'type'=>\Elementor\Controls_Manager::URL,'default'=>['url'=>home_url('/contact/')],'placeholder'=>'https://']);
        $this->end_controls_section();
        $this->register_style_section();
    }
    protected function render(){
        $s=$this->get_settings_for_display();
        $url=!empty($s['button_link']['url'])?$s['button_link']['url']:home_url('/contact/');
        $target=!empty($s['button_link']['is_external'])?' target="_blank"':'';
        $rel=!empty($s['button_link']['nofollow'])?' rel="nofollow noopener noreferrer"':(!empty($s['button_link']['is_external'])?' rel="noopener noreferrer"':'');
        echo '<section class="srlc-legal-widget srlc-legal-cta"><div><h2>'.esc_html($s['heading']??'').'</h2><p>'.esc_html($s['description']??'').'</p></div><a href="'.esc_url($url).'"'.$target.$rel.'>'.esc_html($s['button_text']??'').'</a></section>';
    }
}
