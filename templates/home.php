<?php

declare(strict_types=1);

?>
        <section class="hero container" aria-labelledby="hero-title">
            <div class="hero-copy">
                <p class="eyebrow"><span class="small-star" aria-hidden="true">✳</span> Dla tych, którzy tworzą światy</p>
                <h1 id="hero-title">Twój świat.<br>Wszystko jest<br><em>połączone.</em></h1>
                <p class="hero-description">Każda postać ma swoją historię. Każde miejsce skrywa tajemnicę. Zobacz, jak pojedyncze pomysły mogą stworzyć spójne uniwersum.</p>
                <a class="button" href="#idea">Odkryj WorldGraph <span aria-hidden="true">↗</span></a>
                <p class="hero-note">Od pierwszej notatki do ostatniego rozdziału.</p>
            </div>

            <figure class="world-preview" id="world-preview" aria-labelledby="world-caption">
                <div class="preview-heading">
                    <span class="eyebrow">Mały fragment wielkiej historii</span>
                    <span class="demo-tag">Dane przykładowe</span>
                </div>

                <svg class="world-graph" viewBox="0 0 600 490" role="img" aria-labelledby="graph-title graph-description">
                    <title id="graph-title">Powiązania Elary w świecie Asteria</title>
                    <desc id="graph-description">Przykładowa postać Elara należy do Srebrnego Zakonu, odkrywa Wieżę Świtu, zna Liorę, posiada Kompas Północy i uczestniczy w Nocy dwóch księżyców. Wszystkie elementy należą do świata Asteria.</desc>
                    <defs>
                        <pattern id="graph-dots" width="22" height="22" patternUnits="userSpaceOnUse">
                            <circle class="graph-dot" cx="1" cy="1" r="0.7"/>
                        </pattern>
                    </defs>
                    <rect width="600" height="490" fill="url(#graph-dots)"/>
                    <ellipse class="graph-orbit" cx="300" cy="255" rx="230" ry="174"/>
                    <ellipse class="graph-orbit inner-orbit" cx="300" cy="255" rx="116" ry="100"/>

                    <g class="graph-connections">
                        <path d="M300 218V106"/>
                        <path d="M267 237 135 170"/>
                        <path d="m335 239 127-60"/>
                        <path d="m268 277-120 74"/>
                        <path d="m334 277 128 74"/>
                    </g>
                    <g class="relation-labels">
                        <text x="310" y="155">uczestniczy</text>
                        <text x="175" y="193" transform="rotate(27 175 193)">należy do</text>
                        <text x="392" y="203" transform="rotate(-25 392 203)">odkrywa</text>
                        <text x="205" y="310" transform="rotate(-32 205 310)">zna</text>
                        <text x="387" y="308" transform="rotate(30 387 308)">posiada</text>
                    </g>

                    <g class="graph-node event-node" transform="translate(300 78)">
                        <circle class="node-halo" r="35"/>
                        <circle class="node-background" r="27"/>
                        <path d="M-10 0a10 10 0 0 0 15 9A12 12 0 0 1 1-12 11 11 0 0 0-10 0Z"/>
                    </g>
                    <text class="node-name" x="300" y="25">Noc dwóch księżyców</text>
                    <text class="node-kind" x="300" y="44">WYDARZENIE</text>

                    <g class="graph-node faction-node" transform="translate(107 156)">
                        <circle class="node-halo" r="36"/>
                        <circle class="node-background" r="28"/>
                        <path d="M0-13 11-8v9C11 8 0 14 0 14S-11 8-11 1v-9L0-13Z"/>
                        <path d="M0-7v14m-6-9h12"/>
                    </g>
                    <text class="node-name" x="110" y="99">Srebrny Zakon</text>
                    <text class="node-kind" x="110" y="118">FRAKCJA</text>

                    <g class="graph-node location-node" transform="translate(490 166)">
                        <circle class="node-halo" r="36"/>
                        <circle class="node-background" r="28"/>
                        <path d="M-9 12V-9h5v-5h8v5h5v21H-9Zm6 0V5h6v7M-3-3h6"/>
                    </g>
                    <text class="node-name" x="490" y="109">Wieża Świtu</text>
                    <text class="node-kind" x="490" y="128">LOKACJA</text>

                    <g class="central-node" transform="translate(300 255)">
                        <circle class="central-halo" r="52"/>
                        <circle class="central-background" r="39"/>
                        <circle cx="0" cy="-8" r="7"/>
                        <path d="M-13 15v-3a13 13 0 0 1 26 0v3"/>
                    </g>
                    <text class="central-name" x="300" y="329">Elara</text>
                    <text class="node-kind" x="300" y="350">POSTAĆ</text>

                    <g class="graph-node character-node" transform="translate(122 367)">
                        <circle class="node-halo" r="36"/>
                        <circle class="node-background" r="28"/>
                        <circle cx="0" cy="-6" r="5"/>
                        <path d="M-10 11v-2a10 10 0 0 1 20 0v2"/>
                    </g>
                    <text class="node-name" x="122" y="424">Liora</text>
                    <text class="node-kind" x="122" y="445">POSTAĆ</text>

                    <g class="graph-node artifact-node" transform="translate(488 367)">
                        <circle class="node-halo" r="36"/>
                        <circle class="node-background" r="28"/>
                        <circle r="13"/>
                        <path d="m6-6-3 9-9 3 3-9 9-3Z"/>
                    </g>
                    <text class="node-name" x="488" y="424">Kompas Północy</text>
                    <text class="node-kind" x="488" y="445">ARTEFAKT</text>
                </svg>

                <figcaption id="world-caption" class="preview-caption">
                    <div><span class="world-symbol" aria-hidden="true">◈</span> Asteria <span class="world-caption-detail">/ świat przykładowy</span></div>
                    <span>6 elementów <span aria-hidden="true">·</span> 5 relacji</span>
                </figcaption>
            </figure>
        </section>

        <section class="idea-section container" id="idea" aria-labelledby="idea-title">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">Jedna przestrzeń. Wiele historii.</p>
                    <h2 id="idea-title">Nadaj pomysłom<br>miejsce w swoim świecie.</h2>
                </div>
                <p>WorldGraph to projekt narzędzia dla autorów, scenarzystów i twórców RPG. Pomysł jest prosty: połączyć wiedzę o świecie z historiami, które się w nim rozgrywają.</p>
            </div>

            <div class="feature-grid">
                <article class="feature">
                    <div class="feature-heading"><span class="feature-number">01</span><span class="feature-symbol" aria-hidden="true">✧</span></div>
                    <h3>Każdy szczegół ma znaczenie.</h3>
                    <p>Postacie, lokacje, frakcje i artefakty — planowana encyklopedia zbierze elementy uniwersum w jednym miejscu.</p>
                    <span class="feature-category">Encyklopedia świata</span>
                </article>
                <article class="feature">
                    <div class="feature-heading"><span class="feature-number">02</span><span class="feature-symbol" aria-hidden="true">⌘</span></div>
                    <h3>Historie żyją między wierszami.</h3>
                    <p>Kto zna kogo? Do kogo należy tajemniczy artefakt? Przykładowy graf pokazuje, jak można zobaczyć te powiązania.</p>
                    <span class="feature-category">Sieć relacji</span>
                </article>
                <article class="feature">
                    <div class="feature-heading"><span class="feature-number">03</span><span class="feature-symbol" aria-hidden="true">◷</span></div>
                    <h3>Wszystko ma swój czas.</h3>
                    <p>Planowana chronologia uporządkuje wydarzenia według kalendarza twojego świata i pomoże dostrzec sprzeczności.</p>
                    <span class="feature-category">Chronologia i spójność</span>
                </article>
            </div>
        </section>
