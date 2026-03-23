<?php
/**
 * @var \App\View\AppView $this
 * @var array<string, list<string>> $errors
 * @var array<string, mixed> $data
 */

use Cake\Core\Configure;

$this->assign('title', 'Contact us');
$recaptchaSiteKey = (string)Configure::read('Recaptcha.siteKey', '');
$this->append('script', '<script src="https://www.google.com/recaptcha/api.js" async defer></script>');
$this->append('css', $this->Html->css(['contact']));
?>

<main id="main-content" class="contact-page">
    <section class="contact-section">
        <div class="container">
            <div class="contact-shell">
                <div class="contact-card">
                    <div class="contact-back">
                        <?= $this->Html->link('← Back to Home', '/', ['class' => 'contact-back-link']) ?>
                    </div>

                    <header class="contact-header">
                        <p class="eyebrow">Contact us</p>
                        <h1>Get in touch</h1>
                        <p class="contact-intro">
                            Questions about open captions, English subtitles, or this site?
                            Send us a message and we will reply by email.
                        </p>
                    </header>

                    <?= $this->Form->create(null, ['id' => 'contact-form', 'class' => 'contact-form']) ?>
                    <fieldset class="contact-fieldset">
                        <div class="contact-field">
                            <label for="name">Name <span class="req" aria-hidden="true">*</span></label>
                            <input
                                type="text"
                                name="name"
                                id="name"
                                required
                                maxlength="120"
                                value="<?= h($data['name'] ?? '') ?>"
                                class="<?= !empty($errors['name']) ? 'input-error' : '' ?>"
                                autocomplete="name"
                            >
                            <?php if (!empty($errors['name'][0])) : ?>
                                <p class="field-error" role="alert"><?= h($errors['name'][0]) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="contact-field">
                            <label for="email">Email address <span class="req" aria-hidden="true">*</span></label>
                            <input
                                type="email"
                                name="email"
                                id="email"
                                required
                                value="<?= h($data['email'] ?? '') ?>"
                                class="<?= !empty($errors['email']) ? 'input-error' : '' ?>"
                                autocomplete="email"
                            >
                            <?php if (!empty($errors['email'][0])) : ?>
                                <p class="field-error" role="alert"><?= h($errors['email'][0]) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="contact-field">
                            <label for="phone">Phone <span class="optional">(optional)</span></label>
                            <input
                                type="tel"
                                name="phone"
                                id="phone"
                                maxlength="40"
                                value="<?= h($data['phone'] ?? '') ?>"
                                class="<?= !empty($errors['phone']) ? 'input-error' : '' ?>"
                                autocomplete="tel"
                            >
                            <?php if (!empty($errors['phone'][0])) : ?>
                                <p class="field-error" role="alert"><?= h($errors['phone'][0]) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="contact-field">
                            <label for="subject">Subject <span class="req" aria-hidden="true">*</span></label>
                            <input
                                type="text"
                                name="subject"
                                id="subject"
                                required
                                maxlength="200"
                                value="<?= h($data['subject'] ?? '') ?>"
                                class="<?= !empty($errors['subject']) ? 'input-error' : '' ?>"
                            >
                            <?php if (!empty($errors['subject'][0])) : ?>
                                <p class="field-error" role="alert"><?= h($errors['subject'][0]) ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="contact-field">
                            <label for="message">Message <span class="req" aria-hidden="true">*</span></label>
                            <textarea
                                name="message"
                                id="message"
                                required
                                rows="6"
                                maxlength="5000"
                                class="<?= !empty($errors['message']) ? 'input-error' : '' ?>"
                                placeholder="Please describe your question (at least 10 characters)."
                            ><?= h($data['message'] ?? '') ?></textarea>
                            <?php if (!empty($errors['message'][0])) : ?>
                                <p class="field-error" role="alert"><?= h($errors['message'][0]) ?></p>
                            <?php endif; ?>
                        </div>
                    </fieldset>

                    <?php if (!empty($errors['recaptcha'][0])) : ?>
                        <p class="field-error recaptcha-error" role="alert"><?= h($errors['recaptcha'][0]) ?></p>
                    <?php endif; ?>

                    <div class="contact-recaptcha">
                        <div class="g-recaptcha" data-sitekey="<?= h($recaptchaSiteKey) ?>"></div>
                    </div>

                    <div class="contact-actions">
                        <?= $this->Form->button('Send message', ['class' => 'button button-primary contact-submit']) ?>
                    </div>
                    <?= $this->Form->end() ?>

                    <p class="contact-note">
                        <small>
                            We use reCAPTCHA to reduce spam. By submitting this form you agree to Google’s
                            <?= $this->Html->link('Privacy Policy', 'https://policies.google.com/privacy', ['target' => '_blank', 'rel' => 'noopener']) ?>
                            and
                            <?= $this->Html->link('Terms of Service', 'https://policies.google.com/terms', ['target' => '_blank', 'rel' => 'noopener']) ?>.
                        </small>
                    </p>
                </div>
            </div>
        </div>
    </section>
</main>
