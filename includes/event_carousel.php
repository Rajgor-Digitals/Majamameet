<?php
/**
 * Reusable Animated Event Carousel Component
 * Uses sample dummy event data without modifying the database schema.
 */
$carousel_events = [
    [
        'title' => 'Mundra Music Fest',
        'category' => 'Concert',
        'badge_class' => 'badge-concert',
        'icon' => 'fa-music',
        'location' => 'Mundra Auditorium',
        'datetime' => '25/12/2026 • 7:00 PM',
        'tickets' => '500+ Tickets',
        'image' => 'https://images.unsplash.com/photo-1470229722913-7c0e2dbbafd3?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'Kutch Food Fiesta',
        'category' => 'Food Festival',
        'badge_class' => 'badge-food',
        'icon' => 'fa-utensils',
        'location' => 'Mundra Ground',
        'datetime' => '20/12/2026 • 5:00 PM',
        'tickets' => '1K+ Tickets',
        'image' => 'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'Startup Meetup',
        'category' => 'Networking',
        'badge_class' => 'badge-networking',
        'icon' => 'fa-users',
        'location' => 'Mundra Innovation Center',
        'datetime' => '22/12/2026 • 4:00 PM',
        'tickets' => '150+ Tickets',
        'image' => 'https://images.unsplash.com/photo-1515187029135-18ee286d815b?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'Photography Exhibition',
        'category' => 'Exhibition',
        'badge_class' => 'badge-exhibition',
        'icon' => 'fa-camera',
        'location' => 'Bhuj Art Gallery',
        'datetime' => '28/12/2026 • 11:00 AM',
        'tickets' => '300+ Tickets',
        'image' => 'https://images.unsplash.com/photo-1531058020387-3be344556be6?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'Garba Night',
        'category' => 'Cultural',
        'badge_class' => 'badge-cultural',
        'icon' => 'fa-star',
        'location' => 'Mundra Sports Complex',
        'datetime' => '15/12/2026 • 8:00 PM',
        'tickets' => '2K+ Tickets',
        'image' => 'https://images.unsplash.com/photo-1514525253161-7a46d19cd819?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'title' => 'Web Development Workshop',
        'category' => 'Workshop',
        'badge_class' => 'badge-workshop',
        'icon' => 'fa-gear',
        'location' => 'Mundra Tech Hub',
        'datetime' => '18/12/2026 • 10:00 AM',
        'tickets' => '200+ Tickets',
        'image' => 'https://images.unsplash.com/photo-1517694712202-14dd9538aa97?auto=format&fit=crop&w=700&q=80',
    ],
];
?>

<section class="mm-carousel-section" aria-label="Featured Upcoming Events">
    <div class="mm-carousel-viewport" id="mmCarouselViewport">
        <div class="mm-carousel-stage" id="mmCarouselStage">
            <?php foreach ($carousel_events as $index => $ev): ?>
                <article class="mm-event-card" data-index="<?php echo $index; ?>">
                    <div class="mm-event-card-inner">
                        <div class="mm-card-cover">
                            <img src="<?php echo htmlspecialchars($ev['image']); ?>"
                                alt="<?php echo htmlspecialchars($ev['title']); ?>" loading="lazy" decoding="async">
                            <span class="mm-category-badge <?php echo htmlspecialchars($ev['badge_class']); ?>">
                                <i class="fas <?php echo htmlspecialchars($ev['icon']); ?>"></i>
                                <?php echo htmlspecialchars($ev['category']); ?>
                            </span>
                        </div>
                        <div class="mm-card-body">
                            <h3 class="mm-card-title"><?php echo htmlspecialchars($ev['title']); ?></h3>
                            <ul class="mm-card-meta">
                                <li>
                                    <i class="fas fa-location-dot"></i>
                                    <span><?php echo htmlspecialchars($ev['location']); ?></span>
                                </li>
                                <li>
                                    <i class="fas fa-calendar-days"></i>
                                    <span><?php echo htmlspecialchars($ev['datetime']); ?></span>
                                </li>
                                <li class="mm-meta-tickets">
                                    <i class="fas fa-ticket-alt"></i>
                                    <span><?php echo htmlspecialchars($ev['tickets']); ?></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="mm-carousel-dots" id="mmCarouselDots" role="tablist" aria-label="Event carousel pagination">
        <?php foreach ($carousel_events as $index => $ev): ?>
            <button type="button" class="mm-dot<?php echo $index === 0 ? ' active' : ''; ?>"
                data-dot="<?php echo $index; ?>" aria-label="Show <?php echo htmlspecialchars($ev['title']); ?>"></button>
        <?php endforeach; ?>
    </div>
</section>

<script>
    (function () {
        const viewport = document.getElementById('mmCarouselViewport');
        const cards = Array.from(document.querySelectorAll('#mmCarouselStage .mm-event-card'));
        const dots = Array.from(document.querySelectorAll('#mmCarouselDots .mm-dot'));
        const total = cards.length;
        if (!viewport || total === 0) return;

        let offset = 0;           // Continuous virtual index at center
        let targetOffset = null;  // Used when user clicks a pagination dot
        let isPaused = false;
        let lastTime = performance.now();
        const speed = 0.28;       // Cards per second (smooth, relaxed right-to-left glide)

        function getSpacing() {
            const w = viewport.clientWidth;
            if (w <= 380) return 178;
            if (w <= 540) return 196;
            if (w <= 900) return 196;
            return 204;
        }

        function wrapDistance(diff) {
            const half = total / 2;
            let d = ((diff % total) + total) % total;
            if (d > half) d -= total;
            return d;
        }

        function render() {
            const w = viewport.clientWidth;
            const spacing = getSpacing();
            const isSmall = w <= 540;
            const archScale = isSmall ? 0.65 : 1;
            let activeIdx = 0;
            let minAbsDist = Infinity;

            for (let i = 0; i < total; i++) {
                const d = wrapDistance(i - offset);
                const absD = Math.abs(d);

                if (absD < minAbsDist) {
                    minAbsDist = absD;
                    activeIdx = i;
                }

                // Hide cards far outside viewport so wrap-around is completely invisible
                if (absD > 2.65) {
                    cards[i].style.opacity = '0';
                    cards[i].style.pointerEvents = 'none';
                    cards[i].style.zIndex = '0';
                    continue;
                }

                const tx = d * spacing;
                // Rainbow arch: center card sits at the peak, outer cards curve downward & tilt slightly
                const ty = (-10 + Math.pow(Math.min(absD, 2.3), 1.6) * 13) * archScale;
                const rot = d * (isSmall ? 3.0 : 4.2);
                const scale = Math.max(0.72, (isSmall ? 1.0 : 1.04) - absD * 0.13);
                // Smooth fade-in from right and fade-out to left (stronger on small screens)
                const fadeLimit = isSmall ? 1.45 : 2.45;
                const fadePower = isSmall ? 1.35 : 1.55;
                const opacity = Math.max(0, 1 - Math.pow(absD / fadeLimit, fadePower));
                const zIndex = Math.round(50 - absD * 12);

                cards[i].style.transform = `translate3d(${tx.toFixed(2)}px, ${ty.toFixed(2)}px, 0) rotate(${rot.toFixed(2)}deg) scale(${scale.toFixed(4)})`;
                cards[i].style.opacity = opacity.toFixed(3);
                cards[i].style.zIndex = String(zIndex);
                cards[i].style.pointerEvents = absD < 2.1 ? 'auto' : 'none';
                cards[i].classList.toggle('is-center', absD < 0.45);
            }

            dots.forEach((dot, idx) => {
                dot.classList.toggle('active', idx === activeIdx);
            });
        }

        function tick(now) {
            const dt = Math.min((now - lastTime) / 1000, 0.05);
            lastTime = now;

            let moved = false;
            if (targetOffset !== null) {
                const diff = wrapDistance(targetOffset - offset);
                if (Math.abs(diff) < 0.005) {
                    offset = ((targetOffset % total) + total) % total;
                    targetOffset = null;
                } else {
                    offset = ((offset + diff * Math.min(1, dt * 7)) % total + total) % total;
                }
                moved = true;
            } else if (!isPaused) {
                offset = (offset + speed * dt) % total;
                moved = true;
            }

            if (moved) {
                render();
            }
            requestAnimationFrame(tick);
        }

        cards.forEach((card) => {
            card.addEventListener('mouseenter', () => { isPaused = true; });
            card.addEventListener('mouseleave', () => { isPaused = false; });
        });

        // Mobile touch pause & swipe support
        let touchStartX = null;
        viewport.addEventListener('touchstart', (e) => {
            isPaused = true;
            touchStartX = e.touches[0].clientX;
        }, { passive: true });

        viewport.addEventListener('touchend', (e) => {
            if (touchStartX !== null && e.changedTouches.length > 0) {
                const dx = e.changedTouches[0].clientX - touchStartX;
                if (Math.abs(dx) > 35) {
                    const dir = dx < 0 ? 1 : -1;
                    targetOffset = (Math.round(offset) + dir + total) % total;
                }
            }
            touchStartX = null;
            isPaused = false;
        }, { passive: true });

        viewport.addEventListener('touchcancel', () => {
            touchStartX = null;
            isPaused = false;
        }, { passive: true });

        dots.forEach((dot) => {
            dot.addEventListener('click', () => {
                targetOffset = Number(dot.dataset.dot);
            });
        });

        window.addEventListener('resize', render);
        render();
        requestAnimationFrame(tick);
    })();
</script>