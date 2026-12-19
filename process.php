<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/page-title.php';

$pageTitle = 'Manufacturing Process | Shree Gurukrupa Metal Cast';
$activePage = 'process';

$PROCESS_STAGES = [
    [
        'id' => 'stage-01',
        'num' => '01',
        'short' => 'Sourcing',
        'title' => 'Raw Material Sourcing & Alloy Verification',
        'summary' => 'Every component begins with certified brass, copper, stainless steel, and mild steel raw materials sourced from approved mills with full batch traceability.',
        'image' => 'assets/images/process_sourcing.jpg',
        'alt' => 'Certified brass billets, rods, and ingots in raw material storage',
        'badge' => 'Material Traceability',
        'points' => [
            'IS 319 Type (I), BS 249, IS 292, IS 1264, and ASTM B584 brass grades',
            'Stainless Steel (303, 304), Mild Steel (EN 1A), Copper, and Aluminum alloys',
            'Incoming chemical composition and dimensional bar/ingot inspection',
            'RoHS and custom alloy specification compliance prior to batch release',
        ],
    ],
    [
        'id' => 'stage-02',
        'num' => '02',
        'short' => 'Engineering',
        'title' => 'CAD Engineering & Tooling Development',
        'summary' => 'Customer 2D/3D drawings or physical samples are translated into production-ready AutoCAD blueprints, tooling, dies, and inspection gauges.',
        'image' => 'assets/images/engineering.jpg',
        'alt' => 'AutoCAD technical drawing and precision component engineering',
        'badge' => 'Drawing-Based Setup',
        'points' => [
            'AutoCAD technical drawing review and manufacturability assessment',
            'Custom mould, die, jig, and fixture development before batch production',
            'Thread engineering across ISO Metric, BSP, BSW, NPT, UNC, UNF, PG, and BA',
            'First-article sample validation against customer tolerances',
        ],
    ],
    [
        'id' => 'stage-03',
        'num' => '03',
        'short' => 'Casting & Forging',
        'title' => 'Sand Casting, Die Casting & Hot Forging',
        'summary' => 'Controlled melting, pouring, and forming processes matched to component geometry, structural strength, and production volume requirements.',
        'image' => 'assets/images/brass_sand_casting/1.jpg',
        'alt' => 'Brass sand casting and die casting industrial components',
        'badge' => 'Foundry & Forming',
        'points' => [
            'Brass Sand Casting for complex geometries, propellers, impellers, and blanks',
            'Brass Die Casting for repeatable dimensions and smoother out-of-die finishes',
            'Hot Brass Forging for dense grain structure in high-stress valve & fitting parts',
            'Controlled furnace temperature and clean gating/riser removal',
        ],
    ],
    [
        'id' => 'stage-04',
        'num' => '04',
        'short' => 'Machining',
        'title' => 'Precision CNC, VMC & SPM Machining',
        'summary' => 'High-accuracy turning, milling, threading, and surface finishing executed on CNC, VMC, and dedicated SPM machines for consistent tolerances.',
        'image' => 'assets/images/infra.jpg',
        'alt' => 'CNC machining center turning precision brass components',
        'badge' => 'Precision Turning & Plating',
        'points' => [
            'Multi-axis CNC turning, VMC milling, and high-speed SPM operations',
            'Precision internal/external threading, knurling, slotting, and grooving',
            'In-house deburring, vibratory finishing, and surface preparation',
            'Natural, Electro-Tinned, Nickel, Chrome, Zinc Blue, Silver, and Gold finishes',
        ],
    ],
    [
        'id' => 'stage-05',
        'num' => '05',
        'short' => 'Quality & Testing',
        'title' => 'In-Process & Final Quality Testing',
        'summary' => 'Guided by our ISO 9001:2015 quality commitment, every batch undergoes dimensional, thread, surface, and mechanical verification before packing.',
        'image' => 'assets/images/instruments.jpg',
        'alt' => 'Quality control metrology and testing instruments',
        'badge' => 'ISO 9001:2015 QMS',
        'points' => [
            'Digital Vernier Callipers, Micrometers, and Thickness Gauges',
            'Thread Ring & Plug Gauges for 100% fitment verification',
            'Hardness Testing Machine, Force Testing Machine, and Surface Roughness Tester',
            'Stage-wise in-process checks plus final pre-dispatch lot audit',
        ],
    ],
    [
        'id' => 'stage-06',
        'num' => '06',
        'short' => 'Global Delivery',
        'title' => 'Export-Grade Packaging & Global Delivery',
        'summary' => 'Finished components are protected against moisture and transit wear, labelled by batch and part code, and dispatched across India and worldwide.',
        'image' => 'assets/images/process_delivery.jpg',
        'alt' => 'Export-grade cartons and wooden crates ready for global delivery',
        'badge' => 'Worldwide Dispatch',
        'points' => [
            'Anti-tarnish, moisture-resistant inner poly-bagging and protective wrapping',
            'Corrugated inner boxes, strapped master cartons, and heat-treated wooden crates',
            'Printed packing lists, part numbers, and batch traceability labels on every lot',
            'Coordinated domestic logistics and international air/sea freight dispatch',
        ],
    ],
];

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
renderPageTitle('Manufacturing Process', 'assets/images/banner-process.jpg');
?>
      <section class="process-overview-section section-padding">
        <div class="container">
          <div class="row">
            <div class="col col-md-10 col-md-offset-1">
              <div class="section-title-s3">
                <h2>From Raw Alloy Sourcing to Global Delivery</h2>
                <p>
                  Established in 1996 in Rajkot, Gujarat, Shree Gurukrupa Metal Cast follows a
                  disciplined six-stage workflow so every brass, copper, stainless steel, and
                  mild steel component meets exact drawing tolerances and export timelines.
                </p>
              </div>
            </div>
          </div>

          <div class="process-stepper-wrap" aria-label="Manufacturing workflow stages">
            <div class="process-progress-track" aria-hidden="true">
              <div class="process-progress-fill" id="processProgressFill"></div>
            </div>
            <div class="process-stepper" role="tablist">
              <?php foreach ($PROCESS_STAGES as $idx => $stage): ?>
                <button
                  type="button"
                  class="process-step-btn<?= $idx === 0 ? ' is-active' : '' ?>"
                  data-target="<?= e($stage['id']) ?>"
                  data-step-index="<?= $idx ?>"
                  role="tab"
                  aria-selected="<?= $idx === 0 ? 'true' : 'false' ?>"
                >
                  <span class="process-step-num"><?= e($stage['num']) ?></span>
                  <span class="process-step-label"><?= e($stage['short']) ?></span>
                </button>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </section>

      <section class="process-stages-section section-padding bg-1">
        <div class="container">
          <div class="process-stages-list" id="processStagesList">
            <div class="process-rail" aria-hidden="true">
              <div class="process-rail-fill" id="processRailFill"></div>
            </div>
            <?php foreach ($PROCESS_STAGES as $idx => $stage): ?>
              <?php $isReversed = ($idx % 2 === 1); ?>
              <article
                id="<?= e($stage['id']) ?>"
                class="process-stage-card<?= $idx === 0 ? ' is-active is-reached' : '' ?><?= $isReversed ? ' is-reversed' : '' ?>"
                data-step-index="<?= $idx ?>"
              >
                <span class="process-stage-node" aria-hidden="true"><?= e($stage['num']) ?></span>
                <div class="process-stage-media">
                  <img src="<?= e($stage['image']) ?>" alt="<?= e($stage['alt']) ?>" />
                  <span class="process-stage-badge"><?= e($stage['num']) ?> · <?= e($stage['badge']) ?></span>
                </div>
                <div class="process-stage-body">
                  <div class="process-stage-meta">Stage <?= e($stage['num']) ?> of 06</div>
                  <h3><?= e($stage['title']) ?></h3>
                  <p><?= e($stage['summary']) ?></p>
                  <ul class="process-stage-list">
                    <?php foreach ($stage['points'] as $pt): ?>
                      <li><i class="ti-arrow-right" aria-hidden="true"></i> <span><?= e($pt) ?></span></li>
                    <?php endforeach; ?>
                  </ul>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        </div>
      </section>

      <section class="process-globe-section metallic-dark-section section-padding" aria-label="Global Export Delivery Network">
        <div class="container">
          <div class="process-globe-grid">
            <div class="process-globe-stage">
              <canvas id="processGlobalGlobe" aria-label="Interactive 3D Global Delivery Globe"></canvas>
            </div>
            <div class="process-globe-copy">
              <div class="process-stage-meta">Global Export Network</div>
              <h2>Delivering Precision Metal Components Worldwide</h2>
              <p>
                From our manufacturing facility in Rajkot, Gujarat, Shree Gurukrupa Metal Cast
                supplies custom brass, copper, stainless steel, and mild steel components to OEMs,
                distributors, and industrial buyers across major global trade corridors.
              </p>
              <div class="process-regions-grid">
                <div class="process-region-pill">
                  <strong>Europe &amp; UK</strong>
                  <span>Germany, UK, Italy, Netherlands</span>
                </div>
                <div class="process-region-pill">
                  <strong>North America</strong>
                  <span>USA, Canada, Mexico</span>
                </div>
                <div class="process-region-pill">
                  <strong>Middle East</strong>
                  <span>UAE, Saudi Arabia, Oman</span>
                </div>
                <div class="process-region-pill">
                  <strong>Asia-Pacific</strong>
                  <span>Singapore, Japan, Australia</span>
                </div>
              </div>
              <div class="process-globe-actions">
                <a href="contacts.php?product=Custom+%2F+Other+Metal+Component#inquiry" class="theme-btn-s2">
                  Request Export Quote
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="metallic-dark-section section-padding">
        <div class="container">
          <div class="row">
            <div class="col col-md-10 col-md-offset-1">
              <div class="section-title-s3 process-dark-title">
                <h2>Built for Consistency &amp; Export Readiness</h2>
              </div>
            </div>
          </div>
          <div class="process-metrics-grid">
            <div class="process-metric-card">
              <span class="process-metric-value">1996</span>
              <span class="process-metric-label">Manufacturing Experience</span>
            </div>
            <div class="process-metric-card">
              <span class="process-metric-value">ISO 9001:2015</span>
              <span class="process-metric-label">Quality Management</span>
            </div>
            <div class="process-metric-card">
              <span class="process-metric-value">6 Stages</span>
              <span class="process-metric-label">Controlled Workflow</span>
            </div>
            <div class="process-metric-card">
              <span class="process-metric-value">Global</span>
              <span class="process-metric-label">Export-Ready Dispatch</span>
            </div>
          </div>
        </div>
      </section>

      <section class="process-cta-section section-padding">
        <div class="container">
          <div class="process-cta-box">
            <div class="process-cta-copy">
              <h2>Have a Drawing or Custom Specification?</h2>
              <p>
                Share your technical drawings, alloy grade, and required quantity for a prompt
                manufacturing review and quotation.
              </p>
            </div>
            <div class="process-cta-actions">
              <a href="contacts.php#inquiry" class="theme-btn-s2">Request a Quote</a>
              <a href="products.php" class="theme-btn-outline">Explore Products</a>
            </div>
          </div>
        </div>
      </section>
<?php
require __DIR__ . '/includes/footer.php';
