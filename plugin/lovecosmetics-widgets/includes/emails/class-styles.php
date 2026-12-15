<?php
/**
 * Stylesheet of the store emails, built from the design tokens (Brand). WooCommerce copies these
 * rules into style attributes before sending (Gmail and Outlook drop most <style> rules); the
 * @media rules for phones stay in <style> for the clients that read them (Apple Mail, iOS, Gmail
 * apps). Only properties mail clients support: no flex, grid or CSS variables. The inbox preview
 * line is hidden without display:none (WooCommerce removes such elements). The second block
 * styles the markup of WooCommerce templates the plugin does not replace (and of other plugins).
 */

namespace LoveCosmetics\Widgets\Emails;

defined( 'ABSPATH' ) || exit;

final class Styles {

	public static function css(): string {
		$c       = Brand::colors();
		$body    = Brand::font_body();
		$heading = Brand::font_heading();
		$card    = Brand::radius( 'radius_md' );
		$small   = Brand::radius( 'radius_sm' );
		$pill    = Brand::radius( 'btn_radius' );
		$tag     = Brand::radius( 'radius_xs' );

		return <<<CSS
body, .lc-em-body { margin: 0; padding: 0; background-color: {$c['page']}; color: {$c['text']}; font-family: {$body}; font-size: 15px; line-height: 1.5; -webkit-text-size-adjust: 100%; }
.lc-em-body table { border-collapse: collapse; }
.lc-em-body img { border: 0; outline: none; text-decoration: none; display: block; }
.lc-em-body a { color: {$c['primary']}; }
.lc-em-page { background-color: {$c['page']}; width: 100%; }
.lc-em-preview { mso-hide: all; visibility: hidden; font-size: 1px; line-height: 1px; max-height: 0; max-width: 0; opacity: 0; overflow: hidden; color: {$c['page']}; }
.lc-em-container { width: 100%; max-width: 600px; }
.lc-em-logo { padding: 32px 24px 24px; text-align: center; }
.lc-em-logo a { text-decoration: none; }
.lc-em-logo img { display: inline-block; max-width: 220px; height: auto; }
.lc-em-wordmark { font-family: {$heading}; font-size: 26px; line-height: 1.1; letter-spacing: -0.02em; color: {$c['primary']}; text-decoration: none; }
.lc-em-card { background-color: {$c['surface']}; border: 1px solid {$c['border']}; border-radius: {$card}px; }
.lc-em-hero { padding: 36px 40px 8px; }
.lc-em-eyebrow { margin: 0 0 10px; font-size: 12px; line-height: 1.4; letter-spacing: 0.08em; text-transform: uppercase; color: {$c['muted']}; }
.lc-em-h1 { margin: 0; font-family: {$heading}; font-size: 28px; line-height: 1.15; font-weight: 400; letter-spacing: -0.02em; color: {$c['heading']}; }
.lc-em-content { padding: 16px 40px 36px; }
.lc-em-content p, .lc-em-p { margin: 0 0 14px; font-size: 15px; line-height: 1.55; color: {$c['text']}; }
.lc-em-lead { font-size: 16px; }
.lc-em-note { background-color: {$c['soft']}; border-radius: {$small}px; padding: 16px 18px; color: {$c['heading']}; font-size: 15px; line-height: 1.5; }
.lc-em-quote { border-left: 3px solid {$c['accent']}; padding: 4px 0 4px 16px; color: {$c['heading']}; font-style: italic; }
.lc-em-btn-cell { background-color: {$c['btn_bg']}; border-radius: {$pill}px; text-align: center; }
.lc-em-btn { display: inline-block; padding: 14px 28px; font-family: {$body}; font-size: 15px; font-weight: 600; line-height: 1.2; color: {$c['btn_text']} !important; text-decoration: none; border-radius: {$pill}px; }
.lc-em-btn-cell--secondary { background-color: {$c['btn2_bg']}; }
.lc-em-btn--secondary { color: {$c['btn2_text']} !important; }
.lc-em-h2 { margin: 0 0 12px; font-family: {$heading}; font-size: 18px; line-height: 1.25; font-weight: 400; color: {$c['heading']}; }
.lc-em-section { padding-top: 28px; }
.lc-em-panel { background-color: {$c['page']}; border-radius: {$small}px; padding: 16px 18px; }
.lc-em-facts td { padding: 5px 0; font-size: 14px; line-height: 1.45; vertical-align: top; color: {$c['text']}; }
.lc-em-facts .lc-em-fact-label { width: 42%; padding-right: 12px; color: {$c['muted']}; }
.lc-em-pill { display: inline-block; padding: 3px 10px; border-radius: {$pill}px; font-size: 12px; line-height: 1.5; font-weight: 600; }
.lc-em-pill--done { background-color: {$c['primary']}; color: {$c['btn_text']}; }
.lc-em-pill--active { background-color: {$c['accent']}; color: {$c['heading']}; }
.lc-em-pill--wait { background-color: {$c['soft']}; color: {$c['heading']}; }
.lc-em-pill--muted { background-color: {$c['border']}; color: {$c['muted']}; }
.lc-em-item td { padding: 14px 0; border-bottom: 1px solid {$c['border']}; vertical-align: top; }
.lc-em-thumb { width: 72px; padding-right: 14px !important; }
.lc-em-thumb img { width: 64px; height: 64px; border-radius: {$small}px; background-color: {$c['soft']}; }
.lc-em-thumb-empty { width: 64px; height: 64px; border-radius: {$small}px; background-color: {$c['soft']}; }
.lc-em-name { margin: 0 0 4px; font-size: 15px; line-height: 1.35; font-weight: 600; color: {$c['heading']}; }
.lc-em-meta { margin: 0; font-size: 13px; line-height: 1.45; color: {$c['muted']}; }
.lc-em-meta b { font-weight: 600; color: {$c['text']}; }
.lc-em-price { width: 120px; text-align: right; white-space: nowrap; }
.lc-em-now { font-size: 15px; font-weight: 600; color: {$c['heading']}; }
.lc-em-now--sale { color: {$c['primary']}; }
.lc-em-old { font-size: 13px; color: {$c['muted']}; text-decoration: line-through; }
.lc-em-badge { display: inline-block; padding: 1px 7px; border-radius: {$tag}px; background-color: {$c['primary']}; color: {$c['btn_text']}; font-size: 11px; line-height: 1.6; font-weight: 600; }
.lc-em-save { font-size: 12px; color: {$c['success']}; }
.lc-em-rows td { padding: 6px 0; font-size: 14px; line-height: 1.45; color: {$c['text']}; vertical-align: top; }
.lc-em-rows .lc-em-row-value { text-align: right; white-space: nowrap; padding-left: 12px; }
.lc-em-rows .lc-em-row--sale td, .lc-em-rows .lc-em-row--discount td { color: {$c['primary']}; }
.lc-em-total td { padding: 14px 0 0; border-top: 1px solid {$c['border_dark']}; font-family: {$heading}; font-size: 20px; line-height: 1.3; color: {$c['heading']}; }
.lc-em-total .lc-em-row-value { text-align: right; white-space: nowrap; }
.lc-em-total del { font-size: 14px; color: {$c['muted']}; }
.lc-em-total ins { text-decoration: none; }
.lc-em-benefit { margin: 12px 0 0 !important; padding: 10px 14px; border-radius: {$small}px; background-color: {$c['soft']}; font-size: 14px !important; color: {$c['primary']} !important; text-align: right; }
.lc-em-muted { color: {$c['muted']}; }
.lc-em-code { font-weight: 600; letter-spacing: 0.04em; }
.lc-em-footer { padding: 28px 24px 40px; text-align: center; font-size: 13px; line-height: 1.6; color: {$c['muted']}; }
.lc-em-footer p { margin: 0 0 8px; }
.lc-em-footer a { color: {$c['heading']}; text-decoration: none; }
.lc-em-socials a { display: inline-block; margin: 0 6px; padding: 6px 14px; border-radius: {$pill}px; background-color: {$c['soft']}; color: {$c['heading']}; font-size: 13px; text-decoration: none; }
.lc-em-fine { font-size: 12px; color: {$c['muted']}; }

h1 { margin: 0 0 16px; font-family: {$heading}; font-size: 26px; line-height: 1.2; font-weight: 400; color: {$c['heading']}; }
h2 { margin: 0 0 12px; font-family: {$heading}; font-size: 18px; line-height: 1.3; font-weight: 400; color: {$c['heading']}; }
h3 { margin: 0 0 8px; font-size: 15px; line-height: 1.35; font-weight: 600; color: {$c['heading']}; }
.td { color: {$c['text']}; border: 1px solid {$c['border']}; vertical-align: middle; padding: 10px; }
table.td { border-collapse: collapse; width: 100%; }
.address { padding: 12px 14px; border: 1px solid {$c['border']}; border-radius: {$small}px; font-style: normal; color: {$c['text']}; }
.link, .text { color: {$c['primary']}; }
.hr { border-top: 1px solid {$c['border']}; margin: 16px 0; }
blockquote { margin: 0 0 14px; border-left: 3px solid {$c['accent']}; padding: 4px 0 4px 16px; color: {$c['heading']}; }

@media only screen and (max-width: 620px) {
	.lc-em-hero { padding: 28px 22px 4px !important; }
	.lc-em-content { padding: 12px 22px 28px !important; }
	.lc-em-h1 { font-size: 23px !important; }
	.lc-em-logo { padding: 24px 16px 18px !important; }
	.lc-em-thumb { width: 60px !important; padding-right: 10px !important; }
	.lc-em-thumb img, .lc-em-thumb-empty { width: 52px !important; height: 52px !important; }
	.lc-em-price { width: 96px !important; }
	.lc-em-facts .lc-em-fact-label { width: 38% !important; }
	.lc-em-btn-table { width: 100% !important; }
	.lc-em-btn { display: block !important; }
	.lc-em-total td { font-size: 18px !important; }
}
CSS;
	}
}
