<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/products-data.php';
require_once __DIR__ . '/includes/page-title.php';

$pageTitle = 'Products | Shree Gurukrupa Metal Cast';
$activePage = 'products';

require __DIR__ . '/includes/head.php';
require __DIR__ . '/includes/header.php';
renderPageTitle('Our Products', 'assets/images/banner-products.jpg');
?>
      <?php
      $argentSlides = [];
      foreach ($PRODUCTS_PAGE_ITEMS as $idx => $item) {
          $slug = $item['slug'];
          $detail = $PRODUCT_DETAILS[$slug] ?? null;
          if (!$detail) {
              continue;
          }
          $imgSrc = $detail['images'][0] ?? $item['image'];
          $overviewText = 'Precision ' . $item['name'] . ' manufactured to customer drawings and international standards.';
          if (preg_match('/<th>(?:Overview|Process &amp; Scope|Product Range)<\/th>\s*<td>(.*?)<\/td>/s', $detail['tableHtml'], $m)) {
              $plain = trim(preg_replace('/\s+/', ' ', strip_tags($m[1])));
              if ($plain !== '') {
                  $overviewText = strlen($plain) > 130 ? substr($plain, 0, 127) . '...' : $plain;
              }
          }
          $argentSlides[] = [
              'index' => $idx,
              'slug' => $slug,
              'title' => $detail['heading'],
              'image' => $imgSrc,
              'category' => 'Shree Gurukrupa Metal Cast',
              'year' => 'ISO 9001:2015',
              'description' => $overviewText,
              'inquiryHref' => 'contacts.php?product=' . urlencode($item['name']) . '#inquiry',
              'tableHtml' => $detail['tableHtml'],
          ];
      }
      ?>
      <section class="argent-products-section bg-1" aria-label="All Product Categories & Specifications">
        <div class="argent-scroll-runway" id="argentScrollRunway">
          <div class="parallax-container" id="argentParallax">
            <ul class="project-list" id="argentProjectList"></ul>

            <div class="minimap">
              <div class="minimap-wrapper">
                <div class="minimap-img-preview" id="argentMinimapImg"></div>
                <div class="minimap-info-list" id="argentMinimapInfo"></div>
                <div class="minimap-progress-track" aria-hidden="true">
                  <div class="minimap-progress-fill" id="argentProgressFill"></div>
                </div>
              </div>
              <div class="minimap-controls">
                <button type="button" class="minimap-ctrl-btn" id="argentPrevBtn" aria-label="Previous product">
                  <i class="fa fa-chevron-up" aria-hidden="true"></i> Prev
                </button>
                <span class="minimap-hint">Scroll down to explore all 14 products</span>
                <button type="button" class="minimap-ctrl-btn" id="argentNextBtn" aria-label="Next product">
                  Next <i class="fa fa-chevron-down" aria-hidden="true"></i>
                </button>
              </div>
            </div>
          </div>
        </div>

        <script id="argentProductsData" type="application/json"><?= json_encode($argentSlides, JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

        <!-- Product Specification Modal -->
        <div id="argentSpecModal" class="lightbox-backdrop argent-spec-backdrop" role="dialog" aria-modal="true" hidden>
          <div class="argent-spec-dialog">
            <button type="button" id="argentSpecClose" class="lightbox-close" aria-label="Close specifications">&times;</button>
            <h3 id="argentSpecTitle" class="product-catalogue-title"></h3>
            <div id="argentSpecBody" class="product-spec-table"></div>
            <div class="argent-spec-footer">
              <a id="argentSpecInquire" href="contacts.php#inquiry" class="theme-btn-s2">Inquire About This Product</a>
            </div>
          </div>
        </div>
      </section>

      <section id="quality" class="about-section section-padding project-section bg-1">
        <div class="container">
          <div class="row">
            <div class="col col-md-5">
              <div class="grid">
                <div class="img-holder ">
                  <a href="assets/images/iso_certificate_big.jpg" class="fancybox" data-lightbox="true" aria-label="View ISO Certificate">
                    <i class="fa fa-search"></i>
                  </a>
                  <img src="assets/images/iso_certificate.jpg" alt="Shree Gurukrupa Metal Cast ISO 9001:2015 Certificate" />
                </div>
              </div>
            </div>
            <div class="col col-md-7">
              <div class="details about-pad">
                <div class="section-title">
                  <h2>ISO 9001:2015 Certified</h2>
                </div>
                <p>
                  At Shree Gurukrupa Metal Cast, we believe that quality is not just a
                  standard; it is the foundation of every successful business
                  relationship. Established in 1996, we understand the importance of
                  accuracy, durability and consistency in metal components.
                </p>
                <p>
                  Our ISO 9001:2015 certified quality management commitment reflects our
                  focus on consistent processes, attention to product specifications,
                  dimensional accuracy and precision across every production requirement.
                </p>
                <p>
                  We maintain a strict focus on material and product quality and
                  customer-specific quality expectations, delivering dependable
                  manufacturing solutions from raw material selection to final dispatch.
                </p>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="mission-vision-section">
        <div class="container">
          <div class="row">
            <div class="col col-xs-12">
              <div class="mission-vision-grids clearfix">
                <div class="grid">
                  <div class="img-holder">
                    <img src="assets/images/testing.jpg" alt="Inspection and testing of brass components" />
                  </div>
                  <h3>Inspection &amp; Testing</h3>
                  <p>
                    Our Inspection Department has a comprehensive stock of gauges,
                    micrometers, together with material testing facilities. The finished
                    products are tested on different quality parameters such as
                    dimensional accuracy, durability and strength.
                  </p>
                </div>
                <div class="grid">
                  <div class="img-holder">
                    <img src="assets/images/engineering.jpg" alt="Design engineering and CAD technical drawings" />
                  </div>
                  <h3>Design Engineering</h3>
                  <p>
                    We create drawings by using the AutoCAD Software as per customer's
                    specifications and it will be sent to production department. We are
                    also able to produce any kind of customized brass components.
                  </p>
                </div>
                <div class="grid">
                  <div class="img-holder">
                    <img src="assets/images/packaging.jpg" alt="Export-grade packaging of precision brass components" />
                  </div>
                  <h3>Packaging</h3>
                  <p>
                    Within the scope of picking each order or suborder are directed to a
                    particular packing location. The completeness of whole order can be
                    checked here optionally. Then the packing list gets printed to be
                    included into the packing and the whole order is packed and
                    dispatched.
                  </p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="story-section-s2 section-padding">
        <div class="container">
          <div class="row">
            <div class="col col-md-6">
              <div class="instruments-media">
                <img src="assets/images/instruments.jpg" alt="Quality control and metrology instruments" />
              </div>
            </div>
            <div class="col col-md-6">
              <div class="right-col">
                <div class="section-title text-left">
                  <h2 class="">Quality Control Instruments</h2>
                  <p class="mar-top-20">
                    Quality is a key to our success and our QMS enable us to meet the
                    requirements of our customers.
                  </p>
                </div>
                <div class="story-list">
                  <div class="clearfix">
                    <ul>
                      <li>
                        <i class="ti-arrow-right"></i> Digital Vernier Calliper
                      </li>
                      <li>
                        <i class="ti-arrow-right"></i> Hardness Testing Machine
                      </li>
                      <li>
                        <i class="ti-arrow-right"></i> Surface Roughness Tester
                      </li>
                      <li>
                        <i class="ti-arrow-right"></i> Force Testing Machine
                      </li>
                      <li>
                        <i class="ti-arrow-right"></i> Micro Meter
                      </li>
                      <li>
                        <i class="ti-arrow-right"></i> Thickness Gauges
                      </li>
                      <li>
                        <i class="ti-arrow-right"></i> Ring &amp; Plug Gauges
                      </li>
                      <li>
                        <i class="ti-arrow-right"></i> Thread &amp; Ring Gauges
                      </li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      <section class="metallic-dark-section sg-standards-section section-padding">
        <div class="container">
          <div class="row">
            <div class="col col-md-10 col-md-offset-1">
              <div class="section-title-s3 process-dark-title">
                <h2>Alloy, Thread &amp; Surface Finish Standards</h2>
                <p>
                  Engineered to international material grades, thread profiles, and protective
                  coatings for global OEM compatibility.
                </p>
              </div>
            </div>
          </div>

          <div class="sg-standards-grid">
            <div class="sg-standard-card">
              <h3>Brass &amp; Casting Alloys</h3>
              <ul class="sg-standard-tags">
                <li>IS 319 Type (I)</li>
                <li>BS 249 Type (I)</li>
                <li>IS 292 (LCB1, LCB2)</li>
                <li>BS 1400 (SCB, HTB)</li>
                <li>ASTM B584</li>
                <li>IS 1264</li>
                <li>CuZn35Pb2</li>
                <li>Custom Grades</li>
              </ul>
            </div>
            <div class="sg-standard-card">
              <h3>Multi-Metal Grades</h3>
              <ul class="sg-standard-tags">
                <li>Stainless Steel 303</li>
                <li>Stainless Steel 304</li>
                <li>Mild Steel EN 1A</li>
                <li>BS 970 230M07</li>
                <li>Electrolytic Copper</li>
                <li>Aluminum 1070</li>
              </ul>
            </div>
            <div class="sg-standard-card">
              <h3>Thread Standards</h3>
              <ul class="sg-standard-tags">
                <li>ISO Metric (M2+)</li>
                <li>BSP / BSPT</li>
                <li>BSW / BSF / BSB</li>
                <li>NPT / NPTF</li>
                <li>UNC / UNF / UNEF</li>
                <li>PG &amp; BA Threads</li>
              </ul>
            </div>
            <div class="sg-standard-card">
              <h3>Surface Finishes</h3>
              <ul class="sg-standard-tags">
                <li>Natural Brass</li>
                <li>Electro-Tinned</li>
                <li>Nickel Plated</li>
                <li>Chrome Plated</li>
                <li>Zinc Blue</li>
                <li>Silver / Gold / Custom</li>
              </ul>
            </div>
          </div>
        </div>
      </section>

      <section class="sg-readiness-section section-padding bg-1">
        <div class="container">
          <div class="row">
            <div class="col col-md-10 col-md-offset-1">
              <div class="section-title-s3">
                <h2>Commercial &amp; Export Readiness</h2>
                <p>
                  Structured for dependable OEM sampling, quality documentation, and worldwide
                  dispatch from Rajkot, Gujarat.
                </p>
              </div>
            </div>
          </div>

          <div class="sg-readiness-grid">
            <div class="sg-readiness-card">
              <span class="sg-readiness-num">01</span>
              <h3>Drawing &amp; Sample Review</h3>
              <p>Manufacturability assessment from 2D/3D drawings or physical samples prior to tooling.</p>
            </div>
            <div class="sg-readiness-card">
              <span class="sg-readiness-num">02</span>
              <h3>First-Article Inspection</h3>
              <p>Pre-production sample approval and dimensional gauge verification before batch runs.</p>
            </div>
            <div class="sg-readiness-card">
              <span class="sg-readiness-num">03</span>
              <h3>Export-Grade Packaging</h3>
              <p>Moisture-protected poly-bagging, corrugated inner boxes, and heat-treated wooden crates.</p>
            </div>
            <div class="sg-readiness-card">
              <span class="sg-readiness-num">04</span>
              <h3>Flexible Global Dispatch</h3>
              <p>Coordinated domestic and international air/sea freight supporting EXW, FOB, and CIF terms.</p>
            </div>
          </div>

          <div class="sg-readiness-cta">
            <a href="contacts.php#inquiry" class="theme-btn-s2">Request Technical Quote</a>
            <a href="process.php" class="theme-btn-outline">View Manufacturing Process</a>
          </div>
        </div>
      </section>
<?php
require __DIR__ . '/includes/footer.php';
