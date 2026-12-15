<?php
/**
 * Single source of truth for design tokens: defaults, labels, CSS variable names
 * and which tokens mirror Elementor global colors / typography.
 *
 * Defaults come from the Soft Bento design (tokens.css of the prototype).
 */

namespace LoveCosmetics\Widgets\Design_System;

defined( 'ABSPATH' ) || exit;

final class Token_Schema {

	public const OPTION = 'lcw_design_tokens';

	/**
	 * Field shape:
	 *  type      color|font|size|number|text|shadow|select
	 *  var       CSS custom property without the leading "--lc-"
	 *  default   string, or [desktop, tablet, mobile] when responsive
	 *  kit       Elementor kit global id (colors / typography) — value mirrors Site Settings
	 *  unit      appended to numeric values (px, em…)
	 */
	public static function groups(): array {
		return array(
			'colors'     => array(
				'label'  => __( 'Цвета', 'lovecosmetics-widgets' ),
				'fields' => array(
					'primary'       => array( 'label' => __( 'Основной', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-primary', 'default' => '#8A3A44', 'kit' => 'lcprimary' ),
					'accent'        => array( 'label' => __( 'Акцентный', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-accent', 'default' => '#F3C9CC', 'kit' => 'lcaccent' ),
					'secondary'     => array( 'label' => __( 'Второстепенный', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-secondary', 'default' => '#B5707A', 'kit' => 'lcsecondary' ),
					'background'    => array( 'label' => __( 'Фон страницы', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-bg', 'default' => '#FBF4F2', 'kit' => 'lcbg' ),
					'surface'       => array( 'label' => __( 'Фон карточек', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-surface', 'default' => '#FFFFFF', 'kit' => 'lcsurface' ),
					'surface_soft'  => array( 'label' => __( 'Мягкая подложка (фото товара, плашки)', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-surface-soft', 'default' => '#F7E9E8', 'kit' => 'lcsoft' ),
					'heading'       => array( 'label' => __( 'Заголовки', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-heading', 'default' => '#5E2530', 'kit' => 'lcheading' ),
					'text'          => array( 'label' => __( 'Основной текст', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-text', 'default' => '#5E2530', 'kit' => 'lctext' ),
					'text_muted'    => array( 'label' => __( 'Второстепенный текст', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-text-muted', 'default' => '#86686D', 'kit' => 'lcmuted' ),
					'border'        => array( 'label' => __( 'Границы', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-border', 'default' => '#F3E2E1', 'kit' => 'lcborder' ),
					'border_strong' => array( 'label' => __( 'Границы контрастные', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-border-strong', 'default' => '#EBCFD0', 'kit' => 'lcborder2' ),
					'success'       => array( 'label' => __( 'Успех / выгода', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-success', 'default' => '#8A3A44', 'kit' => 'lcsuccess' ),
					'error'         => array( 'label' => __( 'Ошибка', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'color-error', 'default' => '#B3261E', 'kit' => 'lcerror' ),
				),
			),
			'buttons'    => array(
				'label'  => __( 'Кнопки', 'lovecosmetics-widgets' ),
				'fields' => array(
					'btn_bg'          => array( 'label' => __( 'Основная: фон', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'btn-bg', 'default' => '#8A3A44' ),
					'btn_text'        => array( 'label' => __( 'Основная: текст', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'btn-text', 'default' => '#FFFFFF' ),
					'btn_hover_bg'    => array( 'label' => __( 'Основная: фон при наведении', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'btn-hover-bg', 'default' => '#5E2530' ),
					'btn_hover_text'  => array( 'label' => __( 'Основная: текст при наведении', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'btn-hover-text', 'default' => '#FFFFFF' ),
					'btn2_bg'         => array( 'label' => __( 'Вторичная: фон', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'btn2-bg', 'default' => '#F6E4E3' ),
					'btn2_text'       => array( 'label' => __( 'Вторичная: текст', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'btn2-text', 'default' => '#5E2530' ),
					'btn2_hover_bg'   => array( 'label' => __( 'Вторичная: фон при наведении', 'lovecosmetics-widgets' ), 'type' => 'color', 'var' => 'btn2-hover-bg', 'default' => '#EBCFD0' ),
					'btn_radius'      => array( 'label' => __( 'Скругление', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'btn-radius', 'default' => '999' ),
					'btn_pad_y'       => array( 'label' => __( 'Отступ по вертикали', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'btn-pad-y', 'default' => '14' ),
					'btn_pad_x'       => array( 'label' => __( 'Отступ по горизонтали', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'btn-pad-x', 'default' => '26' ),
					'btn_font_size'   => array( 'label' => __( 'Размер текста', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'btn-fs', 'default' => '15' ),
					'btn_transform'   => array(
						'label'   => __( 'Регистр', 'lovecosmetics-widgets' ),
						'type'    => 'select',
						'var'     => 'btn-transform',
						'default' => 'none',
						'options' => array( 'none' => __( 'Как написано', 'lovecosmetics-widgets' ), 'uppercase' => __( 'ПРОПИСНЫЕ', 'lovecosmetics-widgets' ) ),
					),
				),
			),
			'typography' => array(
				'label'  => __( 'Типографика', 'lovecosmetics-widgets' ),
				'fields' => array(
					'font_heading'   => array( 'label' => __( 'Шрифт заголовков', 'lovecosmetics-widgets' ), 'type' => 'font', 'var' => 'font-heading', 'default' => 'Unbounded', 'kit' => 'lcheading' ),
					'font_body'      => array( 'label' => __( 'Шрифт текста', 'lovecosmetics-widgets' ), 'type' => 'font', 'var' => 'font-body', 'default' => 'Manrope', 'kit' => 'lcbody' ),
					'font_button'    => array( 'label' => __( 'Шрифт кнопок', 'lovecosmetics-widgets' ), 'type' => 'font', 'var' => 'font-button', 'default' => 'Manrope', 'kit' => 'lcbutton' ),
					'font_accent'    => array( 'label' => __( 'Шрифт акцентов (категории, мобильное меню)', 'lovecosmetics-widgets' ), 'type' => 'font', 'var' => 'font-accent', 'default' => 'Inter Tight' ),
					'fw_heading'     => array( 'label' => __( 'Насыщенность заголовков', 'lovecosmetics-widgets' ), 'type' => 'number', 'var' => 'fw-heading', 'default' => '400' ),
					'fw_body'        => array( 'label' => __( 'Насыщенность текста', 'lovecosmetics-widgets' ), 'type' => 'number', 'var' => 'fw-body', 'default' => '400' ),
					'fw_strong'      => array( 'label' => __( 'Насыщенность акцентов', 'lovecosmetics-widgets' ), 'type' => 'number', 'var' => 'fw-strong', 'default' => '600' ),
					'fw_button'      => array( 'label' => __( 'Насыщенность кнопок', 'lovecosmetics-widgets' ), 'type' => 'number', 'var' => 'fw-button', 'default' => '600' ),
					'fs_h1'          => array( 'label' => 'H1', 'type' => 'number', 'unit' => 'px', 'var' => 'fs-h1', 'default' => array( '66', '52', '40' ) ),
					'fs_h2'          => array( 'label' => 'H2', 'type' => 'number', 'unit' => 'px', 'var' => 'fs-h2', 'default' => array( '44', '36', '28' ) ),
					'fs_h3'          => array( 'label' => 'H3', 'type' => 'number', 'unit' => 'px', 'var' => 'fs-h3', 'default' => array( '24', '22', '20' ) ),
					'fs_h4'          => array( 'label' => 'H4', 'type' => 'number', 'unit' => 'px', 'var' => 'fs-h4', 'default' => array( '20', '18', '17' ) ),
					'fs_h5'          => array( 'label' => 'H5', 'type' => 'number', 'unit' => 'px', 'var' => 'fs-h5', 'default' => array( '17', '16', '15' ) ),
					'fs_h6'          => array( 'label' => 'H6', 'type' => 'number', 'unit' => 'px', 'var' => 'fs-h6', 'default' => array( '15', '14', '14' ) ),
					'fs_body'        => array( 'label' => __( 'Основной текст', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'fs-body', 'default' => array( '15', '15', '14' ) ),
					'fs_small'       => array( 'label' => __( 'Дополнительный текст', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'fs-small', 'default' => array( '13', '13', '12' ) ),
					'fs_xs'          => array( 'label' => __( 'Мелкий текст (метки)', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'fs-xs', 'default' => array( '11', '11', '10' ) ),
					'lh_heading'     => array( 'label' => __( 'Межстрочный заголовков', 'lovecosmetics-widgets' ), 'type' => 'number', 'var' => 'lh-heading', 'default' => '1.05' ),
					'lh_body'        => array( 'label' => __( 'Межстрочный текста', 'lovecosmetics-widgets' ), 'type' => 'number', 'var' => 'lh-body', 'default' => '1.5' ),
					'ls_heading'     => array( 'label' => __( 'Межбуквенный заголовков', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'em', 'var' => 'ls-heading', 'default' => '-0.04' ),
					'ls_body'        => array( 'label' => __( 'Межбуквенный текста', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'em', 'var' => 'ls-body', 'default' => '0' ),
					'load_fonts'     => array(
						'label'   => __( 'Подключать шрифты Google', 'lovecosmetics-widgets' ),
						'type'    => 'select',
						'default' => 'yes',
						'options' => array( 'yes' => __( 'Да', 'lovecosmetics-widgets' ), 'no' => __( 'Нет (шрифты подключены иначе)', 'lovecosmetics-widgets' ) ),
					),
				),
			),
			'layout'     => array(
				'label'  => __( 'Сетка, отступы, скругления, тени', 'lovecosmetics-widgets' ),
				'fields' => array(
					'container'   => array( 'label' => __( 'Максимальная ширина контейнера', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'container', 'default' => '1400' ),
					'side_pad'    => array( 'label' => __( 'Боковые отступы', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'side-pad', 'default' => array( '20', '20', '16' ) ),
					'section_gap' => array( 'label' => __( 'Расстояние между секциями', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'section-gap', 'default' => array( '100', '80', '56' ) ),
					'grid_gap'    => array( 'label' => __( 'Расстояние между карточками', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'grid-gap', 'default' => array( '20', '16', '12' ) ),
					'radius_xs'   => array( 'label' => __( 'Скругление XS (метки)', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'radius-xs', 'default' => '10' ),
					'radius_sm'   => array( 'label' => __( 'Скругление S (поля, мелкие блоки)', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'radius-sm', 'default' => '14' ),
					'radius_md'   => array( 'label' => __( 'Скругление M (карточки)', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'radius-md', 'default' => '24' ),
					'radius_lg'   => array( 'label' => __( 'Скругление L (карточки товара)', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'radius-lg', 'default' => '28' ),
					'radius_xl'   => array( 'label' => __( 'Скругление XL (баннеры)', 'lovecosmetics-widgets' ), 'type' => 'number', 'unit' => 'px', 'var' => 'radius-xl', 'default' => '40' ),
					'shadow_1'    => array( 'label' => __( 'Тень слабая', 'lovecosmetics-widgets' ), 'type' => 'shadow', 'var' => 'shadow-1', 'default' => '0 4px 14px rgba(94,37,48,.08)' ),
					'shadow_2'    => array( 'label' => __( 'Тень средняя', 'lovecosmetics-widgets' ), 'type' => 'shadow', 'var' => 'shadow-2', 'default' => '0 10px 24px rgba(138,58,68,.25)' ),
					'shadow_3'    => array( 'label' => __( 'Тень сильная', 'lovecosmetics-widgets' ), 'type' => 'shadow', 'var' => 'shadow-3', 'default' => '0 22px 44px -18px rgba(94,37,48,.28)' ),
				),
			),
		);
	}

	/** Flat map key => field (with 'group' added). */
	public static function fields(): array {
		$out = array();
		foreach ( self::groups() as $group => $def ) {
			foreach ( $def['fields'] as $key => $field ) {
				$out[ $key ] = $field + array( 'group' => $group );
			}
		}
		return $out;
	}

	public static function is_responsive( array $field ): bool {
		return is_array( $field['default'] );
	}

	/** Saved values merged over defaults. Responsive values are [desktop, tablet, mobile]. */
	public static function values(): array {
		$saved = get_option( self::OPTION, array() );
		$out   = array();
		foreach ( self::fields() as $key => $field ) {
			$out[ $key ] = $saved[ $key ] ?? $field['default'];
		}
		return $out;
	}
}
