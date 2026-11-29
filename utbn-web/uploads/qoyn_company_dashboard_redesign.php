
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}

// إذا عندك role ومخزّن "partner" استخدمه (اختياري)
if (isset($_SESSION["role"]) && $_SESSION["role"] !== "partner") {
    header("Location: index.php");
    exit;
}
?>
<!doctype html>
<html lang="en" dir="rtl">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width,initial-scale=1"/>
    <title>Company Dashboard</title>

    <!-- Fonts (نفس الرئيسية) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
:root{--navy:#082D5E;--bg:#fff;--soft:#F5F8FD;--line:#E5ECF6;--text:#0B2A55;--muted:#52657C;--blue:#2F7FD9;--purple:#7D63E7;--mint:#32C7B7;--shadow:0 18px 50px rgba(8,45,94,.08);--container:1280px}*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;font-family:Poppins,system-ui,Arial,sans-serif;background:#fff;color:var(--text);overflow-x:hidden}a{text-decoration:none;color:inherit}.nav-wrap{position:fixed;top:0;left:0;right:0;z-index:999;background:rgba(255,255,255,.94);backdrop-filter:blur(14px);border-bottom:1px solid rgba(8,45,94,.04)}.nav{max-width:var(--container);height:76px;margin:auto;padding:0 40px;display:flex;align-items:center;gap:22px;direction:ltr}.logo{font-family:Montserrat,sans-serif;font-size:30px;font-weight:900;letter-spacing:.5px;color:var(--navy)}.logo:before{content:"";display:inline-block;width:16px;height:16px;border-radius:50%;margin-right:6px;background:linear-gradient(135deg,#f1efff 0 45%,var(--navy) 46% 100%)}.nav-spacer{flex:1}.nav-links{display:flex;align-items:center;gap:34px;list-style:none;margin:0;padding:0}.nav-links a{font-size:13px;font-weight:700;color:#111827;padding:10px 0;position:relative;transition:.2s;white-space:nowrap}.nav-links a[data-section]:after{content:"";position:absolute;left:0;right:0;bottom:0;height:3px;background:#87A5CF;border-radius:999px;transform:scaleX(0);transition:.2s}.nav-links a:hover{color:var(--navy);transform:translateY(-1px)}.nav-links a.active{color:#2A66B7!important;background:transparent}.nav-links a.active:after{transform:scaleX(1)}.nav-login{padding:12px 24px!important;border:1px solid #E3EAF4;border-radius:999px;box-shadow:0 8px 20px rgba(8,45,94,.04);font-weight:800!important}.nav-login:hover{background:var(--navy);color:#fff!important}.nav-monkey{height:54px}.progress{display:none}main{padding-top:76px}.container{max-width:var(--container);margin:auto;width:100%;padding:0 40px}section{scroll-margin-top:76px}.muted{color:var(--muted);font-size:13px;line-height:1.85}.btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;border:0;cursor:pointer;border-radius:16px;padding:14px 24px;font-family:Poppins,sans-serif;font-weight:800;font-size:13px;transition:.2s;white-space:nowrap}.btn.primary{background:var(--navy);color:#fff;box-shadow:0 10px 24px rgba(8,45,94,.18)}.btn.primary:hover{transform:translateY(-2px);background:#061f44}.btn.ghost{background:#fff;color:var(--navy);border:1px solid #E6EDF7;box-shadow:0 8px 20px rgba(8,45,94,.04)}.btn.ghost:hover{transform:translateY(-2px);box-shadow:var(--shadow)}#partner{min-height:600px;background:#fff;overflow:hidden;padding:58px 0 48px}.partner-hero-inner{max-width:var(--container);margin:auto;padding:0 40px;display:grid;grid-template-columns:1.02fr .98fr;align-items:center;gap:30px;direction:ltr}.partner-welcome{display:none}.partner-big{font-size:0;margin:0}.partner-big:before{content:"Partner with QOYN";font-family:Montserrat,sans-serif;font-size:46px;line-height:1.08;letter-spacing:-1.2px;font-weight:900;color:var(--navy)}.partner-hero-text{max-width:485px;margin:24px 0 26px;color:var(--muted);font-size:17px;line-height:1.85;font-weight:500}.partner-left:after{content:"";display:block;width:100%;max-width:720px;height:70px;margin-top:100px;background:no-repeat left/contain url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" width="720" height="70" viewBox="0 0 720 70"><g font-family="Montserrat" fill="%23082D5E" font-weight="800"><text x="60" y="28" font-size="23">20K+</text><text x="300" y="28" font-size="23">500+</text><text x="545" y="28" font-size="23">100+</text></g><g font-family="Poppins" fill="%2352657C" font-size="12" font-weight="600"><text x="60" y="48">Students Empowered</text><text x="300" y="48">Projects Delivered</text><text x="545" y="48">Partner Companies</text></g><g fill="%23F1F6FF" stroke="%232F70C8" stroke-width="2"><rect x="0" y="7" width="44" height="44" rx="14"/><rect x="240" y="7" width="44" height="44" rx="14"/><rect x="485" y="7" width="44" height="44" rx="14"/></g></svg>')}.partner-title-wrap:after{content:"Become a Partner  →    Learn More";display:flex;gap:24px;align-items:center;margin-top:28px;font-weight:800;font-size:13px;color:#fff;white-space:pre}.partner-title-wrap:after{background:linear-gradient(90deg,var(--navy) 0 128px,transparent 128px 154px,#fff 154px 270px);border-radius:16px;width:270px;height:48px;color:transparent;box-shadow:inset 0 0 0 1px #E6EDF7}.partner-visual{min-height:470px;position:relative;display:flex;align-items:center;justify-content:center}.partner-visual:before{content:"";position:absolute;width:475px;height:475px;border-radius:50%;background:radial-gradient(circle,#EEF4FF 0 55%,#E5EEFC 56% 72%,transparent 73%);right:46px;top:14px;z-index:0}.partner-visual:after{content:"Building Future\A Talents Together";white-space:pre;position:absolute;z-index:3;left:38px;top:180px;width:190px;padding:60px 18px 22px;background:#fff;border-radius:18px;box-shadow:var(--shadow);font-size:12px;color:#53657A;font-weight:700;line-height:1.55}.partner-visual img{position:relative;z-index:2;width:min(430px,90%);filter:drop-shadow(0 24px 36px rgba(8,45,94,.16));transform:translateY(12px)}#about{min-height:560px;background:#fff;padding:72px 0 84px;overflow:hidden}.about-split{max-width:var(--container);margin:auto;padding:0 40px;display:grid;grid-template-columns:.9fr 1.35fr;gap:70px;align-items:start;position:relative}.about-top{height:auto;min-height:0;background:transparent;padding:0;text-align:left}.about-headline{font-family:Montserrat,sans-serif;font-size:41px;line-height:1.18;letter-spacing:-.8px;font-weight:900;color:var(--navy);margin:28px 0 24px}.about-headline:before{content:"ABOUT QOYN";display:block;font-family:Poppins,sans-serif;font-size:12px;letter-spacing:.4px;color:#2A66B7;margin:0 0 18px;font-weight:800}.about-top-inner:after{content:"We guide students through a structured 3-phase journey designed to turn learning into real-world impact.";display:block;max-width:340px;color:var(--muted);font-size:14px;line-height:2;font-weight:500}.about-circles{position:relative;left:auto;bottom:auto;transform:none;width:100%;grid-column:2;display:grid;grid-template-columns:repeat(3,1fr);gap:0;margin:38px 0 26px}.about-circles:before{content:"";position:absolute;left:45px;right:45px;top:18px;height:2px;background:#E4EAF3}.about-circle{position:relative;z-index:1;margin:auto;width:38px;height:38px;border-radius:50%;background:#fff;border:2px solid #D9D1FF;color:#7D63E7;box-shadow:none;font-family:Montserrat,sans-serif;font-size:0;font-weight:900}.about-circle:nth-child(1):before{content:"01";font-size:11px}.about-circle:nth-child(2){border-color:#B9D8F5;color:#2F7FD9}.about-circle:nth-child(2):before{content:"02";font-size:11px}.about-circle:nth-child(3){border-color:#B9EEE6;color:#24BCAA}.about-circle:nth-child(3):before{content:"03";font-size:11px}.about-bottom{background:transparent;padding:0;grid-column:2}.about-phase-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:54px;text-align:left}.about-phase-card{padding:0}.about-phase-card:before{content:"";display:flex;width:88px;height:88px;border-radius:50%;margin-bottom:24px;background:#F0ECFF}.about-phase-card:nth-child(2):before{background:#EDF6FF}.about-phase-card:nth-child(3):before{background:#EAFBF8}.about-phase-title{font-family:Montserrat,sans-serif;font-size:17px;line-height:1.45;font-weight:900;color:#111B32;margin:0 0 14px}.about-phase-desc{font-size:13px;line-height:2;color:#526277;margin:0;font-weight:500}.about-split:after{content:"";position:absolute;right:72px;bottom:-45px;width:130px;height:95px;opacity:.55;background-image:radial-gradient(#D7E2F2 1.7px,transparent 1.7px);background-size:16px 16px}#paths{min-height:510px;background:#fff;padding:66px 0 80px}.topbar{text-align:left;direction:ltr}.topbar h1,#paths .topbar h1,#phases .topbar h1{font-family:Montserrat,sans-serif;font-size:32px;color:var(--navy);margin:0 0 8px;font-weight:900;letter-spacing:-.5px;text-align:left}.pathsGrid{display:grid;grid-template-columns:repeat(4,1fr);gap:34px;margin-top:30px!important}.phaseCard{background:#fff;border:1px solid #E6EDF7;border-radius:20px;padding:36px 26px 28px;min-height:250px;display:flex;flex-direction:column;justify-content:space-between;box-shadow:0 10px 28px rgba(8,45,94,.035);transition:.22s;text-align:left}.phaseCard:hover{transform:translateY(-6px);box-shadow:var(--shadow);border-color:#D8E3F3}.phaseTitle{font-family:Montserrat,sans-serif;font-size:16px;line-height:1.45;color:#112A52;font-weight:900;margin:0 0 18px}.pathsGrid .phaseTitle:before{content:"";display:flex;width:76px;height:76px;border-radius:50%;margin:0 0 24px;background:#F2EEFF}.pathsGrid .phaseCard:nth-child(2n) .phaseTitle:before{background:#EDF6FF}.pathsGrid .phaseCard:nth-child(3n) .phaseTitle:before{background:#EAFBF8}.pathsGrid .phaseCard:nth-child(4n) .phaseTitle:before{background:#FFF3E8}.pathsGrid .btn.ghost{padding:0;border:0;background:transparent;box-shadow:none;color:#123E74;font-size:13px;margin-top:18px}.pathsGrid .btn.ghost:after{content:"→";font-size:22px}.pathsGrid .btn.ghost:hover{transform:translateX(4px);color:#2F70C8}.list{display:grid!important}.list[style*="display:none"]{display:none!important}.item{display:flex;background:#F8FAFE;border:1px solid #E7EEF8;border-radius:16px;padding:14px;margin-top:10px}.item .btn.primary{padding:10px 14px;border-radius:12px;font-size:11px}#phases{min-height:640px;background:#fff;padding:72px 0 82px;direction:ltr;text-align:left}.phaseGrid{display:grid;grid-template-columns:repeat(3,1fr);gap:38px;margin-top:92px;position:relative}.phaseGrid:before{content:"";position:absolute;left:0;right:0;top:-48px;height:2px;background:#DDE7F5}.phaseGrid .phaseCard:before{content:"01";position:absolute;top:-68px;left:50%;transform:translateX(-50%);width:38px;height:38px;border-radius:50%;background:#fff;border:2px solid #D9D1FF;color:#7D63E7;display:flex;align-items:center;justify-content:center;font-family:Montserrat;font-size:11px;font-weight:900}.phaseGrid .phaseCard:nth-child(2):before{content:"02";border-color:#B9D8F5;color:#2F7FD9}.phaseGrid .phaseCard:nth-child(3):before{content:"03";border-color:#B9EEE6;color:#24BCAA}.phaseGrid .phaseCard{position:relative;min-height:390px;padding:44px 34px}.phaseBadge{display:none}.phaseGrid .phaseTitle{font-size:22px;margin:0 0 24px}.phaseGrid .phaseTitle:before{content:"";display:flex;width:76px;height:76px;border-radius:50%;margin:0 0 30px;background:#F2EEFF}.phaseGrid .phaseCard:nth-child(2) .phaseTitle:before{background:#EDF6FF}.phaseGrid .phaseCard:nth-child(3) .phaseTitle:before{background:#EAFBF8}.phaseDesc{font-size:14px;line-height:2.05;color:#526277;margin:0;max-width:260px}.openBtn{align-self:flex-start;margin-top:34px;padding:14px 31px;border-radius:13px}#social{background:var(--navy);color:#fff;min-height:300px;padding:46px 0 25px}.footer2-grid{display:grid;grid-template-columns:1.2fr .7fr .9fr;gap:105px;direction:ltr}.footer2-brand{font-family:Montserrat;font-size:29px;font-weight:900;margin-bottom:22px}.footer2-brand:before{content:"";display:inline-block;width:27px;height:27px;border-radius:50%;margin-right:8px;background:linear-gradient(135deg,#efeaff 0 45%,#fff 46% 100%);vertical-align:-4px}.footer2-desc{font-size:13px;line-height:1.85;color:rgba(255,255,255,.9);margin:0;max-width:360px}.footer2-title{font-weight:700;margin-bottom:22px;font-size:15px}.footer2-links{display:grid;gap:12px}.footer2-links a{color:#fff;font-size:15px;transition:.18s}.footer2-links a:hover{transform:translateX(4px);opacity:.75}.social-icons{display:flex;gap:14px}.social-icon{width:45px;height:45px;border-radius:12px;background:rgba(255,255,255,.11);display:flex;align-items:center;justify-content:center;color:#fff;transition:.18s}.social-icon:hover{transform:translateY(-3px);background:rgba(255,255,255,.18)}.social-icon svg{width:21px;height:21px;fill:currentColor}.footer2-divider{height:1px;background:rgba(255,255,255,.18);margin:34px 0 14px}.footer2-bottom{text-align:left;font-size:13px;color:rgba(255,255,255,.85);direction:ltr}@media(max-width:1050px){.nav{padding:0 20px}.nav-links{gap:16px}.partner-hero-inner,.about-split{grid-template-columns:1fr}.about-circles,.about-bottom{grid-column:auto}.pathsGrid{grid-template-columns:repeat(2,1fr)}.phaseGrid{grid-template-columns:1fr}.phaseGrid:before,.phaseGrid .phaseCard:before{display:none}.footer2-grid{grid-template-columns:1fr;gap:34px}.about-phase-grid{grid-template-columns:1fr;gap:32px}}@media(max-width:720px){.nav{height:auto;min-height:76px;flex-wrap:wrap}.nav-links{order:3;width:100%;overflow-x:auto;padding-bottom:10px}.nav-monkey{height:42px}.container,.partner-hero-inner,.about-split{padding:0 22px}.partner-big:before{font-size:36px}.partner-hero-text{font-size:14px}.pathsGrid{grid-template-columns:1fr}.about-headline{font-size:32px}.partner-visual:before{right:auto;width:340px;height:340px}.partner-visual img{width:315px}.partner-visual:after{display:none}}
    </style>
</head>

<body>

<!-- NAV -->
<header class="nav-wrap" id="navWrap">
    <div class="progress"><div id="progressBar"></div></div>

    <nav class="nav">
        <a class="logo" href="#partner">QOYN</a>
        <div class="nav-spacer"></div>

        <ul class="nav-links" id="navLinks">
            <li><a href="company_reviews.php">Student Projects</a></li>
            <li><a href="company_chat.php">Our Chat</a></li>
            <li><a href="company_analytics.php">Profile</a></li>
            <li><a data-section="about" href="#about">About</a></li>
            <li><a data-section="paths" href="#paths">Paths</a></li>
            <li><a data-section="phases" href="#phases">Phases</a></li>
            <li><a href="/utbn-backend/api/logout.php" class="nav-login">Logout</a></li>
        </ul>

        <img src="uploads/MONKEY.png" class="nav-monkey" alt="MONKEY Logo">
    </nav>
</header>

<main>

   <section id="partner" class="partner-hero">
    <div class="partner-hero-inner">
        <div class="partner-left">
            <div class="partner-title-wrap">
                <div class="partner-welcome">Welcome</div>
                <h2 class="partner-big">PARTNER</h2>
            </div>

            <p class="partner-hero-text">
                A dedicated space for companies to collaborate with QOYN by providing real learning experiences,
                skill-based challenges, and professional projects that empower students and connect talent to industry needs.
            </p>
        </div>

        <div class="partner-visual">
            <img src="uploads/aa.png" alt="Company">
        </div>
    </div>
</section>

  <!-- 2) About -->
<section id="about">
    <div class="about-split" dir="ltr">

        <!-- Top -->
        <div class="about-top">
            <div class="about-top-inner">
                <h2 class="about-headline">
                    Your Role Across the <span class="t-navy">QOYN</span> Phases
                </h2>

            </div>

            <!-- 3 circles at the end of gray area -->
            <div class="about-circles">
                <div class="about-circle">Phase 1</div>
                <div class="about-circle">Phase 2</div>
                <div class="about-circle">Phase 3</div>
            </div>
        </div>

        <!-- Bottom -->
        <div class="about-bottom">
            <div class="container">
                <div class="about-phase-grid">

                    <!-- Left -->
                    <div class="about-phase-card">
                        <div class="about-phase-title">Individual Company Projects</div>
                        <p class="about-phase-desc">
                            Provide unique short-term projects that simulate real work scenarios for students. Through your projects, students apply their skills, receive AI evaluation, and gain valuable hands-on experience
                        </p>
                    </div>

                    <!-- Middle -->
                    <div class="about-phase-card">
                        <div class="about-phase-title">Individual Company Projects</div>
                        <p class="about-phase-desc">
                            Provide unique short-term projects that simulate real work scenarios for students. Through your projects, students apply their skills, receive AI evaluation, and gain valuable hands-on experience
                        </p>
                    </div>

                    <!-- Right -->
                    <div class="about-phase-card">
                        <div class="about-phase-title">Large Collaborative Industry Projects</div>
                        <p class="about-phase-desc">
                            Launch real company-scale projects where AI forms multidisciplinary student teams. Companies can observe performance, mentor teams, and recruit top talent before graduation.
                        </p>
                    </div>

                </div>
            </div>
        </div>

    </div>
</section>

<section id="paths">
  <div class="container" dir="ltr">
    <div class="topbar">
      <div>
        <h1>Available Paths</h1>
        <div class="muted">Choose a path, then pick the playlists you want to clone to your company.</div>
      </div>
    </div>

    <div id="pathsBox" class="pathsGrid" style="margin-top:16px"></div>
  </div>
</section>

    <!-- 3) Phases -->
    <section id="phases">
        <div class="container">

            <div class="topbar">
                <div>
                    <h1>Manage Your Contributions</h1>
                    <div class="muted">Welcome <b id="companyName">...</b></div>
                    <div class="muted" style="margin-top:6px"> Choose the stage and complete the steps in order. </div>
                </div>
            </div>

            <div class="phaseGrid">

                <div class="phaseCard">
                    <div>
                        <span class="phaseBadge">PHASE 1</span>
                        <div class="phaseTitle">Make your video</div>
                        <p class="phaseDesc">Write a title for the video, upload it, add questions with answers and explanations, then submit the stage.</p>
                    </div>
                    <a class="btn primary openBtn" href="company_phase1.php">Open</a>
                </div>

                <div class="phaseCard">
                    <div>
                        <span class="phaseBadge">PHASE 2</span>
                        <div class="phaseTitle">Course Project</div>
                        <p class="phaseDesc"> Select a course or enter it manually, then write a clear project with a full description for the students.</p>
                    </div>
                    <a class="btn primary openBtn" href="company_phase2.php">Open</a>
                </div>

                <div class="phaseCard">
                    <div>
                        <span class="phaseBadge">PHASE 3</span>
                        <div class="phaseTitle">Big Project (Capstone)</div>
                        <p class="phaseDesc">Define the final capstone project with the requirements and submission method.</p>
                    </div>
                    <a class="btn primary openBtn" href="company_phase3.php">Open</a>
                </div>

            </div>
        </div>
    </section>

    <!-- 4) Social (Footer) -->
    <section id="social">
        <div class="container" dir="ltr">

            <div class="footer2-grid">

                <div>
                    <div class="footer2-brand">QOYN</div>
                    <p class="footer2-desc">
                        QOYN is an AI-powered platform that transforms learning into measurable value. We guide students through
                        structured skill paths, reward achievements with Coins, and connect them to real projects and career
                        opportunities before graduation.
                    </p>
                </div>

                <div>
                    <div class="footer2-title">Quick Links</div>
                    <nav class="footer2-links">
                        <a href="company_analytics.php">Profile</a>
                        <a href="#about">About</a>
                        <a href="#phases">Phases</a>
                    </nav>
                </div>

                <div>
                    <div class="footer2-title">Follow Us</div>
                    <div class="social-icons">
                        <a class="social-icon" href="https://www.instagram.com/qoyn.jo?igsh=dnFoZ3pmMWZodzNo" target="_blank" rel="noopener noreferrer" aria-label="Instagram">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2Zm0 1.8A3.95 3.95 0 0 0 3.8 7.75v8.5a3.95 3.95 0 0 0 3.95 3.95h8.5a3.95 3.95 0 0 0 3.95-3.95v-8.5a3.95 3.95 0 0 0-3.95-3.95h-8.5Zm8.95 1.35a1.1 1.1 0 1 1 0 2.2 1.1 1.1 0 0 1 0-2.2ZM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10Zm0 1.8A3.2 3.2 0 1 0 12 15.2 3.2 3.2 0 0 0 12 8.8Z"/>
                            </svg>
                        </a>

                        <a class="social-icon" href="https://www.linkedin.com/in/qoyn-jo-0b3aab3aa" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M6.94 8.5H3.56V20h3.38V8.5ZM5.25 3A2.02 2.02 0 1 0 5.3 7.04 2.02 2.02 0 0 0 5.25 3Zm15.19 9.74c0-3.45-1.84-5.05-4.29-5.05-1.98 0-2.87 1.09-3.37 1.86V8.5H9.4c.04.7 0 11.5 0 11.5h3.38v-6.42c0-.34.03-.68.13-.92.27-.68.88-1.38 1.91-1.38 1.35 0 1.9 1.03 1.9 2.55V20H20V13.5c0-.35.01-.51.01-.76Z"/>
                            </svg>
                        </a>
                    </div>
                </div>

            </div>

            <div class="footer2-divider"></div>

            <div class="footer2-bottom">
                © 2026 QOYN. All rights reserved.
            </div>
        </div>
    </section>

</main>

<script src="assets/js/company.js"></script>

<script>
    // ===== Navbar scroll behavior + progress =====
    const navWrap = document.getElementById("navWrap");
    const progressBar = document.getElementById("progressBar");

    function updateScrollUI(){
        const y = window.scrollY || document.documentElement.scrollTop;
        navWrap.classList.toggle("scrolled", y > 10);

        const doc = document.documentElement;
        const scrollTop = doc.scrollTop;
        const scrollHeight = doc.scrollHeight - doc.clientHeight;
        const p = scrollHeight > 0 ? (scrollTop / scrollHeight) * 100 : 0;
        progressBar.style.width = p.toFixed(2) + "%";
    }

    window.addEventListener("scroll", updateScrollUI, { passive:true });
    updateScrollUI();

    // ===== Active link highlight by section in view =====
    const links = document.querySelectorAll("#navLinks a[data-section]");
    const sections = Array.from(document.querySelectorAll("main section[id]"));

    function setActive(id){
        links.forEach(a => a.classList.toggle("active", a.dataset.section === id));
    }

    const observer = new IntersectionObserver((entries) => {
        const visible = entries
            .filter(e => e.isIntersecting)
            .sort((a,b) => b.intersectionRatio - a.intersectionRatio)[0];

        if (visible && visible.target && visible.target.id){
            setActive(visible.target.id);
        }
    }, { threshold: [0.25, 0.4, 0.6] });

    sections.forEach(sec => observer.observe(sec));

    const initial = (location.hash || "#partner").replace("#","");
    setActive(initial);
</script>
<script>
const API = "/utbn-backend/api";

function el(tag, cls){
  const x = document.createElement(tag);
  if(cls) x.className = cls;
  return x;
}

async function getJson(url){
  const r = await fetch(url, { credentials:"include" });
  const j = await r.json().catch(()=> ({}));
  if(!r.ok || !j.ok) throw j;
  return j;
}

async function postForm(url, data){
  const r = await fetch(url, {
    method:"POST",
    credentials:"include",
    headers: {"Content-Type":"application/x-www-form-urlencoded"},
    body: new URLSearchParams(data).toString()
  });
  const j = await r.json().catch(()=> ({}));
  if(!r.ok || !j.ok) throw j;
  return j;
}

async function loadPaths(){
  const box = document.getElementById("pathsBox");
  if(!box) return;

  box.innerHTML = `<div style="grid-column:1/-1">Loading paths...</div>`;
  let r;
  try{
    r = await getJson(`${API}/company_available_paths.php`);
  }catch(e){
    box.innerHTML = `<div style="grid-column:1/-1">No paths available (or API error).</div>`;
    return;
  }

  box.innerHTML = "";
  if(!r.items || r.items.length === 0){
    box.innerHTML = `<div style="grid-column:1/-1">No paths activated for your company yet.</div>`;
    return;
  }

  for(const p of r.items){
    const card = el("div","phaseCard");
    card.style.minHeight = "auto";

    card.innerHTML = `
      <div>
        <div class="phaseTitle">${p.title}</div>
        <div class="muted">Role: <b>${p.role_name || p.role_key}</b> | Path ID: ${p.id}</div>
      </div>
      <div style="display:flex; gap:10px; margin-top:14px; justify-content:flex-end; flex-wrap:wrap">
        <button class="btn ghost">View Playlists</button>
      </div>
      <div class="list" style="margin-top:12px; display:none; gap:10px"></div>
    `;

    const btn = card.querySelector("button");
    const list = card.querySelector(".list");

    btn.onclick = async ()=>{
      if(list.style.display === "block"){
        list.style.display = "none";
        btn.textContent = "View Playlists";
        return;
      }

      btn.textContent = "Loading...";
      list.innerHTML = "";
      list.style.display = "block";

      let pls;
      try{
        pls = await getJson(`${API}/company_path_playlists.php?path_id=${p.id}`);
      }catch(e){
        list.innerHTML = "Failed to load playlists.";
        btn.textContent = "View Playlists";
        return;
      }

      btn.textContent = "Hide Playlists";

      for(const pl of pls.items){
        const row = el("div","item");
        row.style.justifyContent = "space-between";
        row.style.alignItems = "center";
        row.style.gap = "10px";

        row.innerHTML = `
          <div style="flex:1">
            <div><b>${pl.name}</b></div>
<div class="muted">
  Subject: ${pl.template_subject || "-"} | Template ID: ${pl.id}
  ${pl.is_selected ? '<span style="margin-left:8px;color:#2ecc71;font-weight:800">✅ Selected</span>' : ''}
</div>          </div>
          <button class="btn primary">Add to my company</button>
        `;

        const addBtn = row.querySelector("button");
        addBtn.onclick = async ()=>{
  addBtn.disabled = true;
  addBtn.textContent = "Adding...";
  try{
    const rr = await postForm(`${API}/company_clone_template_playlist.php`, {
      template_playlist_id: pl.id,
      path_id: p.id
    });

    addBtn.textContent = "Added ✅";
    addBtn.classList.add("ghost");
    addBtn.disabled = true;

    // ✅ افتح Phase 1 مباشرة على النسخة الجديدة
    const go = document.createElement("a");
    go.className = "btn primary";
    go.textContent = "Open Phase 1";
    go.href = `company_phase1.php?playlist_id=${rr.new_playlist_id}`;
    row.appendChild(go);

  }catch(e){
    addBtn.disabled = false;
    addBtn.textContent = "Add to my company";
    alert("Failed to clone playlist");
  }
};

        list.appendChild(row);
      }
    };

    box.appendChild(card);
  }
}

loadPaths();
</script>
</body>
</html>

