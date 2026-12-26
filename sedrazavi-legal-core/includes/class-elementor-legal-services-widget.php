<?php
/**
 * Native Elementor widget for legal service cards.
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('\\Elementor\\Widget_Base')) { return; }
final class SRLC_Elementor_Legal_Services_Widget extends \\Elementor\\Widget_Base {
 public function get_name() { return 'srlc_legal_services'; }
 public function get_title() { return esc_html__('شبکه خدمات حقوقی','sedrazavi-legal-core'); }
 public function get_icon() { return 'eicon-posts-grid'; }
 public function get_categories() { return ['general']; }
 public function get_style_depends() { return ['srlc-elementor-legal-services']; }
 protected function register_controls() {
  $this->start_controls_section('content_section',['label'=>esc_html__('محتوا','sedrazavi-legal-core')]);
  $this->add_control('heading',['label'=>esc_html__('عنوان بخش','sedrazavi-legal-core'),'type'=>\\Elementor\\Controls_Manager::TEXT,'default'=>esc_html__('حوزه‌های تخصصی خدمات حقوقی','sedrazavi-legal-core'),'label_block'=>true]);
  $this->add_control('posts_per_page',['label'=>esc_html__('تعداد خدمات','sedrazavi-legal-core'),'type'=>\\Elementor\\Controls_Manager::NUMBER,'min'=>1,'max'=>12,'default'=>6]);
  $this->add_responsive_control('columns',['label'=>esc_html__('تعداد ستون','sedrazavi-legal-core'),'type'=>\\Elementor\\Controls_Manager::SELECT,'default'=>'3','tablet_default'=>'2','mobile_default'=>'1','options'=>['1'=>'1','2'=>'2','3'=>'3','4'=>'4'],'selectors'=>['{{WRAPPER}} .srlc-elementor-services__grid'=>'grid-template-columns:repeat({{VALUE}},minmax(0,1fr));']]);
  $this->add_control('show_excerpt',['label'=>esc_html__('نمایش توضیحات','sedrazavi-legal-core'),'type'=>\\Elementor\\Controls_Manager::SWITCHER,'default'=>'yes']);
  $this->end_controls_section();
 }
 protected function render() {
  $settings=$this->get_settings_for_display();
  $query=new \\WP_Query(['post_type'=>'sr_legal_service','post_status'=>'publish','posts_per_page'=>max(1,min(12,(int)($settings['posts_per_page']??6))),'no_found_rows'=>true]);
  if (!$query->have_posts()) { if (isset(\\Elementor\\Plugin::$instance->editor) && \\Elementor\\Plugin::$instance->editor->is_edit_mode()) { echo '<p>'.esc_html__('هنوز خدمتی ثبت نشده است.','sedrazavi-legal-core').'</p>'; } return; }
  $columns=isset($settings['columns'])?absint($settings['columns']):3;
  echo '<section class="srlc-elementor-services" style="--srlc-columns:'.esc_attr(max(1,min(4,$columns))).'">';
  if (!empty($settings['heading'])) { echo '<h2 class="srlc-elementor-services__heading">'.esc_html($settings['heading']).'</h2>'; }
  echo '<div class="srlc-elementor-services__grid">';
  while ($query->have_posts()) { $query->the_post();
   echo '<article class="srlc-elementor-services__card">';
   if (has_post_thumbnail()) { echo '<a class="srlc-elementor-services__image" href="'.esc_url(get_permalink()).'">'; the_post_thumbnail('sr-legal-card',['loading'=>'lazy']); echo '</a>'; }
   echo '<h3><a href="'.esc_url(get_permalink()).'">'.esc_html(get_the_title()).'</a></h3>';
   if ('yes' === ($settings['show_excerpt']??'yes')) { echo '<p>'.esc_html(wp_trim_words(get_the_excerpt(),20)).'</p>'; }
   echo '<a class="srlc-elementor-services__link" href="'.esc_url(get_permalink()).'">'.esc_html__('مشاهده جزئیات','sedrazavi-legal-core').' <span aria-hidden="true">←</span></a>';
   echo '</article>';
  }
  echo '</div></section>';
  wp_reset_postdata();
 }
}
