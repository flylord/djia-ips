<?php

declare(strict_types=1);

namespace DjiaIps\Templates;

final class PaymentConfirmation {

	/**
	 * @param array{outcome: string, success: bool, merchant: array<string, string>, transaction: array<string, string>} $args
	 */
	public static function render(array $args, bool $plainText = false): string {
		extract($args);

		$title = __('IPS Skeniraj potvrda o plaćanju', 'djia-ips');
		$merchantTitle = __('Podaci o trgovcu', 'djia-ips');
		$transactionTitle = __('Podaci o transakciji', 'djia-ips');

		if ($plainText) {
			return "\n" . self::plainText($title, $outcome, [$merchantTitle => $merchant, $transactionTitle => $transaction]);
		}

		$color = $success ? '#1e7e34' : '#b32d2e';
		$html = '<div class="djia-ips-confirmation" style="margin:0 0 40px;">';
		$html .= '<h2>' . esc_html($title) . '</h2>';
		$html .= '<p class="djia-ips-outcome" style="font-weight:bold;color:' . esc_attr($color) . ';">' . esc_html($outcome) . '</p>';
		$html .= self::table($merchantTitle, $merchant);
		$html .= self::table($transactionTitle, $transaction);
		$html .= '</div>';

		return $html;
	}

	/**
	 * @param array<string, string> $rows
	 */
	private static function table(string $title, array $rows): string {
		if ($rows === []) {
			return '';
		}

		$html = '<h3>' . esc_html($title) . '</h3>';
		$html .= '<table class="djia-ips-confirmation-table" cellspacing="0" cellpadding="6" style="width:100%;border:1px solid #e5e5e5;margin-bottom:20px;" border="1">';
		foreach ($rows as $label => $value) {
			$html .= '<tr><th scope="row" style="text-align:left;width:40%;">' . esc_html($label) . '</th><td>' . esc_html($value) . '</td></tr>';
		}

		return $html . '</table>';
	}

	/**
	 * @param array<string, array<string, string>> $sections
	 */
	private static function plainText(string $title, string $outcome, array $sections): string {
		$text = mb_strtoupper($title) . "\n\n" . $outcome . "\n";
		foreach ($sections as $sectionTitle => $rows) {
			if ($rows === []) {
				continue;
			}

			$text .= "\n" . $sectionTitle . "\n";
			foreach ($rows as $label => $value) {
				$text .= $label . ': ' . $value . "\n";
			}
		}

		return $text . "\n";
	}

}
