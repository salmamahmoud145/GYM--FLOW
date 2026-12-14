  <!-- HERO SECTION -->
  <section class="hero">
    <div>
      <div class="hero-tag">Elevate Your Athletic Potential</div>
      <h1>More Than A Gym.<br>Your Stronger Self Starts Here.</h1>
      <p class="hero-lead">
        Experience high-performance strength equipment, coach-led group classes, and seamless digital scheduling. Built for athletes, fitness enthusiasts, and anyone committed to personal progress.
      </p>
      <div class="gf-row" style="gap:16px;">
        <a class="btn btn-accent btn-lg" href="<?= e(url('register')) ?>">Join GymFlow Today</a>
        <a class="btn btn-ghost btn-lg" href="#plans-section">Explore Plans &amp; Pricing</a>
      </div>

      <!-- Quick Proof Indicators -->
      <div class="hero-badges">
        <div class="hero-stat">
          <span class="hero-stat-val">40+</span>
          <span class="hero-stat-lbl">Weekly Classes</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-val">3</span>
          <span class="hero-stat-lbl">Specialized Studios</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-val">100%</span>
          <span class="hero-stat-lbl">Certified Trainers</span>
        </div>
        <div class="hero-stat">
          <span class="hero-stat-val">7 Days</span>
          <span class="hero-stat-lbl">Advance Booking</span>
        </div>
      </div>
    </div>

   
    <div class="gf-photo" role="img" aria-label="GymFlow Main Strength Floor">
      <div class="hero-photo-card">
        <h4>The Performance Floor</h4>
        <p style="margin:0; font-size:0.9rem; color:#E6E8FF;">
          Eleiko Olympic Barbells, Hammer Strength Power Racks &amp; Functional Turf.
        </p>
      </div>
    </div>
  </section>

  <div class="gf-container">
   
    <section class="gf-section">
      <header class="gf-page-head center" style="max-width:720px; margin:0 auto 42px;">
        <h2 class="gf-page-title">Why Choose GymFlow</h2>
        <p class="gf-page-sub" style="margin:16px auto 0; font-size:1.15rem;">
          We blend world-class athletic facilities with smart digital class management so you spend more time training and zero time waiting.
        </p>
      </header>

      <div class="gf-grid gf-cols-4">
        <article class="feature-card">
          <div class="feature-icon-box" aria-hidden="true">&#9881;</div>
          <h3>Elite Equipment</h3>
          <p class="muted">
            Hammer Strength selectorized lines, Olympic platforms, dumbbells up to 120 lbs, and top-tier cardio machines.
          </p>
        </article>

        <article class="feature-card">
          <div class="feature-icon-box" aria-hidden="true">&#9733;</div>
          <h3>Expert Coaching</h3>
          <p class="muted">
            Certified master instructors who prioritize proper movement mechanics, progressive overload, and goal achievement.
          </p>
        </article>

        <article class="feature-card">
          <div class="feature-icon-box" aria-hidden="true">&#9776;</div>
          <h3>Smart Scheduling</h3>
          <p class="muted">
            Reserve class spots online, receive automatic waitlist promotion, and cancel hassle-free up to 2 hours prior.
          </p>
        </article>

        <article class="feature-card">
          <div class="feature-icon-box" aria-hidden="true">&#9832;</div>
          <h3>Thermal Recovery</h3>
          <p class="muted">
            Dry infrared saunas and dedicated stretching suites engineered to accelerate muscle repair and mental clarity.
          </p>
        </article>
      </div>
    </section>

     
    <section class="gf-section" style="border-top:2px solid var(--concrete);">
      <header class="gf-page-head center" style="max-width:720px; margin:0 auto 42px;">
        <h2 class="gf-page-title">World-Class Facilities</h2>
        <p class="gf-page-sub" style="margin:16px auto 0; font-size:1.15rem;">
          Designed with intentional zones to help you focus, push your boundaries, and recover properly.
        </p>
      </header>

      <div class="gf-grid gf-cols-3">
        <article class="facility-card">
          <div class="facility-media" style="background-image: url('https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=800&q=80');">
            <span class="facility-badge">Main Strength Floor</span>
          </div>
          <div class="facility-body">
            <h3>The Iron Forge</h3>
            <p class="muted">
              Dedicated power lifting racks, calibrated Olympic plates, deadlift jacks, and a full free-weight dumbbell lineup.
            </p>
          </div>
        </article>

        <article class="facility-card">
          <div class="facility-media" style="background-image: url('https://images.unsplash.com/photo-1518611012118-696072aa579a?auto=format&fit=crop&w=800&q=80');">
            <span class="facility-badge">Studio A &middot; HIIT</span>
          </div>
          <div class="facility-body">
            <h3>Performance Conditioning</h3>
            <p class="muted">
              Sled tracks, SkiErgs, assault bikes, plyo boxes, and kettlebells designed for high-intensity metabolic conditioning.
            </p>
          </div>
        </article>

        <article class="facility-card">
          <div class="facility-media" style="background-image: url('https://images.unsplash.com/photo-1545205597-3d9d02c29597?auto=format&fit=crop&w=800&q=80');">
            <span class="facility-badge">Studio B &middot; Yoga &amp; Flow</span>
          </div>
          <div class="facility-body">
            <h3>Mind &amp; Mobility Studio</h3>
            <p class="muted">
              A serene, climate-controlled space with natural wood flooring dedicated to Power Yoga, Pilates, and mobility flows.
            </p>
          </div>
        </article>
      </div>
    </section>

    
    <section class="gf-section" id="plans-section" style="border-top:2px solid var(--concrete);">
      <header class="gf-page-head center" style="max-width:760px; margin:0 auto 42px;">
        <h2 class="gf-page-title">Membership Plans &amp; Pricing</h2>
        <p class="gf-page-sub" style="margin:16px auto 0; font-size:1.15rem;">
          Transparent monthly rates with no hidden fees. Upgrade, downgrade, or pause anytime directly through your member portal.
        </p>
      </header>

      <div class="gf-grid gf-cols-3" id="home-plans"></div>

      <div class="center" style="margin-top:28px;">
        <p class="muted">
          Looking for corporate or student packages? <a href="<?= e(url('plans')) ?>"><strong>View complete plan comparison &rarr;</strong></a>
        </p>
      </div>
    </section>

    <!-- SECTION 4: BENEFITS OF JOINING -->
    <section class="gf-section" style="border-top:2px solid var(--concrete);">
      <header class="gf-page-head center" style="max-width:720px; margin:0 auto 42px;">
        <h2 class="gf-page-title">The GymFlow Advantage</h2>
        <p class="gf-page-sub" style="margin:16px auto 0; font-size:1.15rem;">
          A complete fitness ecosystem built to support every phase of your workout journey.
        </p>
      </header>

      <div class="gf-grid gf-cols-2">
        <div class="panel" style="display:flex; gap:20px; align-items:flex-start;">
          <div class="avatar" style="flex:none; background:var(--tape); color:var(--ink);">&#10004;</div>
          <div>
            <h3 style="font-size:1.4rem; text-transform:uppercase;">Personalized Member Dashboard</h3>
            <p class="muted" style="margin:0;">
              Log in to view your class credits, active reservations, attendance streak, and personal receipts anytime from desktop or mobile.
            </p>
          </div>
        </div>

        <div class="panel" style="display:flex; gap:20px; align-items:flex-start;">
          <div class="avatar" style="flex:none; background:var(--tape); color:var(--ink);">&#10004;</div>
          <div>
            <h3 style="font-size:1.4rem; text-transform:uppercase;">Self-Service Membership Freezes</h3>
            <p class="muted" style="margin:0;">
              Need to pause billing for medical recovery, injury, or travel? Submit a freeze request online and track approval status in real-time.
            </p>
          </div>
        </div>

        <div class="panel" style="display:flex; gap:20px; align-items:flex-start;">
          <div class="avatar" style="flex:none; background:var(--tape); color:var(--ink);">&#10004;</div>
          <div>
            <h3 style="font-size:1.4rem; text-transform:uppercase;">Instant Digital Check-In</h3>
            <p class="muted" style="margin:0;">
              Swift front-desk verification with your registered email or digital member QR code. Walk in and start training immediately.
            </p>
          </div>
        </div>

        <div class="panel" style="display:flex; gap:20px; align-items:flex-start;">
          <div class="avatar" style="flex:none; background:var(--tape); color:var(--ink);">&#10004;</div>
          <div>
            <h3 style="font-size:1.4rem; text-transform:uppercase;">Supportive Athlete Community</h3>
            <p class="muted" style="margin:0;">
              Train in an energetic, welcoming environment where coaches and fellow members cheer your personal milestones and consistency.
            </p>
          </div>
        </div>
      </div>
    </section>

  
    <section style="margin: 52px 0 24px;">
      <div class="cta-banner">
        <h2>Ready To Unleash Your Potential?</h2>
        <p>
          Join thousands of members who trust GymFlow for their daily workouts, strength goals, and recovery. Sign up today and get started in seconds.
        </p>
        <div class="gf-row" style="justify-content:center; gap:16px;">
          <a class="btn btn-accent btn-lg" href="<?= e(url('register')) ?>">Claim Your Membership</a>
          <a class="btn btn-ghost btn-lg" href="<?= e(url('schedule')) ?>" style="color:#fff; border-color:#fff;">View Class Schedule</a>
        </div>
      </div>
    </section>
  </div>
