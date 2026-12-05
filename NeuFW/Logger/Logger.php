<?php
declare(strict_types=1);
/**
 * NeuFW\Logger\Logger
 *
 * PSR-3 style logging model (in-progress)
 *
 * @since       v6.0.0
 * @author      Nathan (nate/synapt) Bishop
 * @link        https://github.com/synapt/neuframework Github repo
 * @license     MIT (see LICENSE)
 *
 * @todo        Implement some alternative logging mediums other than just file logs
 *
 */

namespace NeuFW\Logger;

use DateTimeImmutable;
use DateTimeZone;
use Psr\Log\AbstractLogger;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;
use Stringable;
use Throwable;
use JsonException;
use DateInvalidTimeZoneException;
use DateMalformedStringException;
use NeuFW\Logger\Exceptions\LoggerException;

/**
 * Logger
 *
 * @since       v6.0.0
 * @version     v6.0.0
 * @package     NeuFW
 * @subpackage  Logger/Logger
 *
 */
class Logger extends AbstractLogger {
    /** @var array */
    private const array VALID_LEVELS = [
        LogLevel::EMERGENCY,
        LogLevel::ALERT,
        LogLevel::CRITICAL,
        LogLevel::ERROR,
        LogLevel::WARNING,
        LogLevel::NOTICE,
        LogLevel::INFO,
        LogLevel::DEBUG,
    ];

    /** @var string */
    private string $directory;

    /** @var DateTimeZone */
    private DateTimeZone $timezone;

    /**
     * Logger::__construct()
     *
     * @access      public
     *
     * @param       string      $directory              Directory to save log files
     * @param       string      $defaultChannel         Default log channel (filename)
     * @param       string      $timezone               Timezone to timestamp in
     * @param       string      $dateFormat             DateTime Format to prefix log entries with
     *
     * @throws      DateInvalidTimeZoneException
     *
     * @return      void
     */
    public function __construct(string $directory, private readonly string $defaultChannel = 'app', string $timezone = 'America/New_York', private readonly string $dateFormat = 'M/d/Y H:i:s') {
        $this->directory = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR;
        $this->timezone  = new DateTimeZone($timezone);
    }

    /**
     * Logger::log()
     *
     * PSR-3 modeled log handler
     *
     * @access      public
     *
     * @param       mixed               $level          Level of the logged event
     * @param       string|Stringable   $message        The message to log in the file
     * @param       array               $context        Extra context of the event, such as exception/trace or interpolation data
     *
     * @throws      LoggerException
     *
     * @return      void
     */
    public function log(mixed $level, string|Stringable $message, array $context = []): void {
        // Verify we have a valid level to the PSR-3 LogLevel levels
        if (is_string($level) === false || in_array($level, self::VALID_LEVELS, true) === false) {
            throw new InvalidArgumentException(sprintf('Invalid log level: "%s"', $level));
        }

        // Sanitize the channel name into a filesystem compatible format (as it'll be used for the log filename), then unset it as we won't use it again
        $channel = $this->sanitizeChannel($context['channel'] ?? $this->defaultChannel);
        unset($context['channel']);

        try {
            // Do some message formatting to prep for the log
            $formattedLine = $this->formatMessage($level, (string)$message, $context);
        }
        catch (DateMalformedStringException|JsonException $e) {
            throw new LoggerException($e->getMessage(), $e->getCode(), $e);
        }

        // And finally write to the log file
        $this->write($formattedLine, $channel);
    }

    /**
     * Logger::formatMessage()
     *
     * Format the message to be logged
     *
     * @access      private
     *
     * @see         Logger::log() for parameter list and descriptions
     *
     * @throws      DateMalformedStringException|JsonException
     *
     * @return      string
     */
    private function formatMessage(string $level, string $message, array $context): string {
        $timestamp = new DateTimeImmutable('now', $this->timezone)->format($this->dateFormat);
        $interpolated = $this->interpolate($message, $context);
        $levelLabel = strtoupper($level);

        $line = sprintf('%s | [%s] %s', $timestamp, $levelLabel, $interpolated);

        if (isset($context['exception']) === true && $context['exception'] instanceof Throwable) {
            $e = $context['exception'];
            $line .= sprintf(
                PHP_EOL . '  Exception: %s: %s in %s:%d' . PHP_EOL . '%s',
                $e::class,
                $e->getMessage(),
                $e->getFile(),
                $e->getLine(),
                $e->getTraceAsString()
            );
        }
        return $line;
    }

    /**
     * Logger::interpolate()
     *
     * Interpolate placeholder contexts in the logged message
     *
     * @access      private
     *
     * @param       string      $message        The message to log in the file
     * @param       array       $context        Extra context of the event, such as exception/trace or interpolation data
     *
     * @throws      JsonException
     *
     * @return      string
     */
    private function interpolate(string $message, array $context): string {
        if (str_contains($message, '{') === false) {
            return $message;
        }

        $replacements = [];
        foreach ($context as $key => $val) {
            if ($key === 'exception') {
                continue;
            }

            if ($val === null || is_scalar($val) === true || $val instanceof Stringable) {
                $replacements['{' . $key . '}'] = (string) $val;
            }
            elseif (is_array($val) === true) {
                $replacements['{' . $key . '}'] = json_encode($val, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES) ?: '[array]';
            }
        }
        return strtr($message, $replacements);
    }

    /**
     * Logger::write()
     *
     * Write the processed message line to the given log channel (file)
     *
     * @access      private
     *
     * @param       string      $message        The message to log in the file
     * @param       string      $channel        The log channel (file) to log to
     *
     * @throws      LoggerException
     *
     * @return      void
     */
    private function write(string $message, string $channel): void {
        $logFile = $this->directory . $channel . '.log';

        if (!$this->ensureWritable($logFile)) {
            $fallbackNotice = sprintf('NOTICE: Unable to write to %s, fell back to PHP error_log', $logFile);

            if (error_log($fallbackNotice) === false || error_log($message) === false) {
                throw new LoggerException(sprintf('Failed writing to "%s" and PHP error_log fallback.', $logFile));
            }
            return;
        }

        $bytes = file_put_contents($logFile, $message . PHP_EOL, FILE_APPEND | LOCK_EX);
        if ($bytes === false) {
            throw new LoggerException(sprintf('Failed writing log entry to "%s".', $logFile));
        }
    }

    /**
     * Logger::ensureWritable()
     *
     * Check if a log file's path and file itself are writable, and if not attempt to create both if necessary
     *
     * @access      private
     *
     * @param       string      $logFile        The path and filename of the logfile we're checking for
     *
     * @return      bool
     */
    private function ensureWritable(string $logFile): bool {
        // Check if log directory exists, if not attempt to create it and re-check if it exists just for the hell of it
        if (is_dir($this->directory) === false && mkdir($this->directory, 0775, true) === false && is_dir($this->directory) === false) {
            return false;
        }

        // Check if the log file already exists
        if (is_file($logFile) === true) {
            return is_writable($logFile);
        }

        // If the log file did not exist, try to create it and return if it's writable
        if (touch($logFile) === true) {
            return is_writable($logFile);
        }

        return false;
    }

    /**
     * Logger::sanitizeChannel()
     *
     * Process a channel name (filename) to ensure it's good for the filesystem
     *
     * @access      private
     *
     * @param       string      $channel        Channel name to process into a filesystem friendly format
     *
     * @return      string
     */
    private function sanitizeChannel(mixed $channel): string {
        // Does it already fit what we're looking for?
        if (is_string($channel) === true && preg_match('/^[a-zA-Z0-9_-]{1,250}$/', $channel) === 1) {
            return $channel;
        }
        // Okay doesn't look like it does, so let's do some processing.

        // This probably shouldn't be a concern at this point but... little extra effort doesn't necessarily hurt
        $filename = basename($channel);

        // Replace anything that isn't a commonly accepted filesystem character with a basic dash
        $filename = preg_replace('/[^\p{L}\p{N}_.-]+/u', '-', $filename);

        // If we have excessive dash's or for some reason dots, let's clean those up now and then trim the end of anything but alphanumeric characters
        $filename = preg_replace('/[' . preg_quote('-', '/') . ']{2,}/', '-', $filename);
        $filename = preg_replace('/\.{2,}/', '.', $filename);
        $filename = trim($filename, '.-_');

        // Now let's make sure we still actually have a channel name after that all lol
        if ($filename !== '') {
            // Looks like we have something, so let's do one final clean up and trim to the common 250~ character limit for file names if it's past that
            return mb_strcut($filename, 0, 250, 'UTF-8');
        }

        // And if our filename was empty after all that, let's return the default channel
        return $this->defaultChannel;
    }

    /**
     * Logger::setDirectory()
     *
     * On the fly change of the active directory to save log files to
     *
     * @access      public
     *
     * @param       string      $directory      New directory name to set to
     *
     * @return      void
     */
    public function setDirectory(string $directory): void {
        $this->directory = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR;
    }
}
