<?php

namespace ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint;

use ProactiveSiteAdvisor\Services\Frontend\Traffic\Contracts\BotSignalInterface;
use ProactiveSiteAdvisor\Services\Frontend\Traffic\Helpers\HeaderReader;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Detects requests carrying any RFC 9421 HTTP Message Signature.
 *
 * @package ProactiveSiteAdvisor\Services\Frontend\Traffic\Signals\Fingerprint
 * @since   1.2.9
 */
class Rfc9421SignatureSignal implements BotSignalInterface
{
    /** Matches a Signature-Input member and captures its label and parameters. */
    private const SIGNATURE_INPUT_MEMBER_PATTERN = '~^\s*([a-z*][a-z0-9_.*-]*)\s*=\s*\((?:"(?:\\\\.|[^"\\\\])*"|[^()"])*\)(.*)$~s';

    /** Matches labeled byte-sequence entries in the Signature header. */
    private const SIGNATURE_LABEL_PATTERN = '~(?:^|,)\s*([a-z*][a-z0-9_.*-]*)\s*=\s*:[A-Za-z0-9+/=]*:~';

    /** {@inheritDoc} */
    public function isBot(): bool
    {
        $input     = trim(HeaderReader::getSignatureInput());
        $signature = trim(HeaderReader::getSignature());

        if ($input === '' || $signature === '') {
            return false;
        }

        preg_match_all(
            self::SIGNATURE_LABEL_PATTERN,
            $signature,
            $signatureMatches
        );

        $signatureLabels = $signatureMatches[1] ?? [];

        if ($signatureLabels === []) {
            return false;
        }

        foreach ($this->splitSignatureInputMembers($input) as $member) {
            if (preg_match(
                    self::SIGNATURE_INPUT_MEMBER_PATTERN,
                    $member,
                    $matches
                ) !== 1) {
                continue;
            }

            if (in_array($matches[1], $signatureLabels, true)) {
                return true;
            }
        }

        return false;
    }

    /** Splits Signature-Input members without splitting commas inside inner lists or quoted strings. */
    private function splitSignatureInputMembers(string $input): array
    {
        $members  = [];
        $start    = 0;
        $depth    = 0;
        $inString = false;
        $escaped  = false;
        $length   = strlen($input);

        for ($index = 0; $index < $length; $index++) {
            $character = $input[$index];

            if ($inString) {
                if ($escaped) {
                    $escaped = false;
                    continue;
                }

                if ($character === '\\') {
                    $escaped = true;
                    continue;
                }

                if ($character === '"') {
                    $inString = false;
                }

                continue;
            }

            if ($character === '"') {
                $inString = true;
                continue;
            }

            if ($character === '(') {
                $depth++;
                continue;
            }

            if ($character === ')' && $depth > 0) {
                $depth--;
                continue;
            }

            if ($character === ',' && $depth === 0) {
                $members[] = substr($input, $start, $index - $start);
                $start     = $index + 1;
            }
        }

        $members[] = substr($input, $start);

        return $members;
    }
}