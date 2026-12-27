<?php

declare(strict_types=1);

$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

?>
<section class="world-list container" aria-labelledby="discover-title">
    <div class="discover">
        <div class="discover__copy">
            <h1 id="discover-title"><?= $escape($translator->t('home.title')) ?> <em><?= $escape($translator->t('home.worlds')) ?></em></h1>
            <p><?= $escape($translator->t('home.intro')) ?></p>
            <div class="discover__actions">
<?php if (isset($data['user'])): ?>
                <?= $components->render('button', ['label' => $translator->t('auth.library.title'), 'href' => $translator->url('/library'), 'icon' => '→']) ?>
<?php else: ?>
                <?= $components->render('button', ['label' => $translator->t('auth.register.title'), 'href' => $translator->url('/register'), 'icon' => '→']) ?>
                <?= $components->render('button', ['label' => $translator->t('auth.login.link'), 'href' => $translator->url('/login'), 'variant' => 'secondary']) ?>
<?php endif; ?>
            </div>
        </div>
        <svg class="discover__landscape" viewBox="0 0 640 350" fill="none" aria-hidden="true">
            <defs>
                <linearGradient id="sun" x2="0" y2="1">
                    <stop stop-color="currentColor"/>
                    <stop offset="1" stop-color="currentColor" stop-opacity=".35"/>
                </linearGradient>
                <linearGradient id="horizon">
                    <stop stop-color="white" stop-opacity="0"/>
                    <stop offset=".14" stop-color="white"/>
                    <stop offset=".89" stop-color="white"/>
                    <stop offset="1" stop-color="white" stop-opacity="0"/>
                </linearGradient>
                <mask id="landscape-edge"><rect width="640" height="350" fill="url(#horizon)"/></mask>
            </defs>
            <g mask="url(#landscape-edge)">
                <circle cx="364" cy="158" r="95" fill="url(#sun)"/>
                <g stroke="currentColor">
                    <circle cx="364" cy="158" r="113" opacity=".45"/>
                    <circle cx="364" cy="158" r="135" stroke-dasharray="1 7" stroke-width="2" opacity=".5"/>
                    <path d="M364 10v27m-5-14h10m-248 86h18m-9-9v18m388-50h12m-6-6v12" stroke-linecap="round"/>
                </g>
                <g fill="currentColor">
                    <path d="M193 41q2 13 12 14-10 1-12 14-2-13-12-14 10-1 12-14M559 106q1 10 9 11-8 1-9 11-1-10-9-11 8-1 9-11"/>
                    <circle cx="159" cy="68" r="2"/><circle cx="460" cy="34" r="2"/><circle cx="574" cy="87" r="2"/>
                </g>
                <g class="discover__ridges" stroke-linejoin="round">
                    <path d="M0 238 92 200l64 12 63-28 15 3 48-36 37 31 16-6 39 17 42-25 16 1 36-26 16 9 48-23 108 70v99H0Z"/>
                    <path d="M127 225l92-41-12 19 75-52-19 31 56 26 47 8 50-48-7 22 59-47-21 35 85-49-33 54 93 51" fill="currentColor" stroke="none" opacity=".2"/>
                    <path d="M0 210q120-65 263 3c130 58 258-90 377-39v99H0Z"/>
                    <path d="M0 209q109-55 244 9T640 199v74H0Z" fill="currentColor" stroke="none" opacity=".16"/>
                    <path d="M0 254c145 0 184-48 303-31 133 20 182-53 337-7v88H0Z"/>
                    <path d="M0 232c171-88 318 91 640 6v81H0Z"/>
                    <path d="M0 283c193 59 398-82 640-27v91H0Z"/>
                </g>
                <g stroke="currentColor" opacity=".7">
                    <path d="M0 244c124-59 258 26 353 11M0 252c117-47 210 9 312 9M65 252c71-14 139 12 191 13M123 272q-39-5-74-1"/>
                    <path d="M50 302c208 25 391-97 590-31M80 314c207 8 370-97 560-35M143 321c168-9 335-90 497-33M207 327c161-17 280-80 433-28M285 328q190-51 290-27M365 325q111-27 176-18"/>
                </g>
            </g>
        </svg>
    </div>
    <div class="empty-worlds">
        <svg width="48" height="48" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
            <circle cx="24" cy="24" r="19"/>
            <path d="m32 16-5 11-11 5 5-11Z" stroke-linejoin="round"/>
            <path d="m21 21 6 6M24 2v6m0 32v6M2 24h6m32 0h6"/>
        </svg>
        <?= $components->render('card', [
            'headingLevel' => 2,
            'title' => $translator->t('home.empty'),
            'text' => $translator->t('home.empty_description'),
        ]) ?>
    </div>
</section>
