<?php

namespace App\Service;

use App\Entity\PasswordResetToken;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class EmailService
{
    public function __construct(
        private MailerInterface $mailer,
        private UrlGeneratorInterface $urlGenerator,
        private TranslatorInterface $translator,
        private string $fromEmail = 'noreply@amajuns.local',
        private string $fromName = 'Am Ajuns',
        private string $frontendUrl = 'http://node.amajuns.lndo.site:5173',
    ) {
    }

    public function sendPasswordResetEmail(PasswordResetToken $resetToken): void
    {
        $user = $resetToken->getUser();
        $locale = $user->getLocale();
        
        // Build the reset URL (frontend URL)
        $resetUrl = sprintf(
            '%s/reset-password?token=%s',
            rtrim($this->frontendUrl, '/'),
            $resetToken->getToken()
        );

        // Get translated content
        $subject = $this->translator->trans('email.password_reset.subject', [], 'messages', $locale);
        
        // Build email body
        $body = $this->buildPasswordResetEmailBody($user->getFirstName(), $resetUrl, $locale);

        $email = (new Email())
            ->from(sprintf('%s <%s>', $this->fromName, $this->fromEmail))
            ->to($user->getEmail())
            ->subject($subject)
            ->html($body);

        $this->mailer->send($email);
    }

    private function buildPasswordResetEmailBody(string $firstName, string $resetUrl, string $locale): string
    {
        $greeting = $this->translator->trans('email.password_reset.greeting', ['name' => $firstName], 'messages', $locale);
        $intro = $this->translator->trans('email.password_reset.intro', [], 'messages', $locale);
        $buttonText = $this->translator->trans('email.password_reset.button', [], 'messages', $locale);
        $expiryNote = $this->translator->trans('email.password_reset.expiry', [], 'messages', $locale);
        $ignoreNote = $this->translator->trans('email.password_reset.ignore', [], 'messages', $locale);
        $footer = $this->translator->trans('email.password_reset.footer', [], 'messages', $locale);

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .container {
            background-color: #f9f9f9;
            border-radius: 8px;
            padding: 30px;
        }
        .button {
            display: inline-block;
            padding: 12px 30px;
            background-color: #1976d2;
            color: white !important;
            text-decoration: none;
            border-radius: 4px;
            margin: 20px 0;
        }
        .footer {
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>{$greeting}</h2>
        <p>{$intro}</p>
        <p style="text-align: center;">
            <a href="{$resetUrl}" class="button">{$buttonText}</a>
        </p>
        <p><small>{$expiryNote}</small></p>
        <p><small>{$ignoreNote}</small></p>
        <div class="footer">
            <p>{$footer}</p>
        </div>
    </div>
</body>
</html>
HTML;
    }
}

