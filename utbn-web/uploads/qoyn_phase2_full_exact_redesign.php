<?php
require_once __DIR__ . "/../utbn-backend/api/session_bootstrap.php";

if (
  !isset($_SESSION["user_id"]) ||
  !isset($_SESSION["role"]) ||
  $_SESSION["role"] !== "student"
) {
  header("Location: login.html");
  exit;
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title data-i18n="phase2_project_page_title">Phase 2 - Project</title>
  <link rel="stylesheet" href="assets/css/style.css"/>
  <script src="assets/js/i18n.js"></script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

  <style>
    :root{
      --navy:#0A2E5D;
      --navyHover:#144270;
      --yellow:#FFC24A;
      --bg:#F6F7F9;
      --card:#ffffff;
      --text:#0B0B0B;
      --muted:rgba(0,0,0,.62);
      --line:rgba(0,0,0,.08);
      --shadow: 0 10px 30px rgba(0,0,0,.08);
      --r: 18px;
      --container: 1200px;
      --homeLight:#EAF3FF;
    }

    *{box-sizing:border-box}

    html{scroll-behavior:smooth}

    body{
      margin:0;
      background: linear-gradient(135deg, #f4f6f9 0%, #e9edf3 100%);
      color: var(--text);
      font-family:"Poppins", system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      direction: ltr;
      text-align: left;
    }

    .wrap{
      max-width:1200px;
      margin:0 auto;
      padding:18px;
      direction: ltr;
    }

    h1,h2,h3,b{
      font-family:"Montserrat", sans-serif;
    }

    .card{
      background: var(--card);
      border:1px solid var(--line);
      border-radius: 18px;
      padding:14px;
      margin-top:12px;
      box-shadow: var(--shadow);
    }

    #submitBox,
    #resultBox{
      background: transparent !important;
      border: none !important;
      box-shadow: none !important;
      border-radius: 0 !important;
      padding: 0 !important;
      margin: 0 auto 18px !important;
      max-width: 1100px;
    }

    #submitBox h3,
    #resultBox h3,
    .project-bottom-boxes h3{
      color: var(--navy);
      font-family:"Montserrat", sans-serif;
      font-weight:800;
      font-size: 30px;
      margin: 0 0 18px 0;
    }

    #submitBox label,
    #resultBox label{
      color: var(--navy) !important;
      font-weight: 700;
    }

    #submitBox .muted,
    #resultBox .muted{
      color: rgba(10,46,93,.82) !important;
    }

    #submitBox input,
    #submitBox textarea{
      border-radius: 16px;
      border: 1px solid rgba(10,46,93,.16);
      background: rgba(255,255,255,.78);
      padding: 14px 16px;
      font-size: 14px;
    }

    #submitBox input:focus,
    #submitBox textarea:focus{
      border-color: rgba(10,46,93,.35);
      box-shadow: 0 0 0 4px rgba(10,46,93,.08);
    }

    #submitBox .btn-primary{
      margin-top: 16px !important;
    }

    @media(max-width:900px){
      .project-bottom-boxes{
        padding: 30px 18px 28px;
      }

      #submitBox h3,
      #resultBox h3,
      .project-bottom-boxes h3{
        font-size: 24px;
      }
    }

    .milestone{
      margin-top:10px;
      padding:12px;
      border-radius:14px;
      border:1px solid var(--line);
      background: rgba(10,46,93,.02);
    }

    textarea,input{
      width:100%;
      border-radius:12px;
      border:1px solid rgba(0,0,0,.12);
      background:#fff;
      color:#111;
      padding:10px;
      outline:none;
      font-family:"Poppins", system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
    }

    textarea{min-height:120px}

    textarea:focus,input:focus{
      border-color: rgba(10,46,93,.35);
      box-shadow: 0 0 0 4px rgba(10,46,93,.08);
    }

    .btn{
      cursor:pointer;
      border:none;
      border-radius:14px;
      padding:10px 14px;
      font-weight:800;
      font-family:"Montserrat", sans-serif;
      letter-spacing:.2px;
    }

    .btn-primary{
      background: var(--navy);
      color:#fff;
      box-shadow: 0 14px 28px rgba(0,0,0,.12);
      transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
    }

    .btn-primary:hover{
      transform: translateY(-1px);
      background: var(--navyHover);
      box-shadow: 0 20px 42px rgba(0,0,0,.16);
    }

    .muted{
      color: var(--muted);
      opacity:1;
      font-size:.95em;
    }

    .row{
      display:flex;
      gap:10px;
      flex-wrap:wrap;
      direction: ltr;
    }

    .pill{
      display:inline-flex;
      align-items:center;
      justify-content:center;
      padding:10px 16px;
      border-radius:999px;
      border:1px solid rgba(10,46,93,.18);
      background: rgba(10,46,93,.06);
      color: var(--navy);
      font-weight:900;
      font-family:"Montserrat", sans-serif;
    }

    .ok{color:#0F9D58}
    .bad{color:#D93025}

    ul{
      margin:8px 0 0 0;
      padding-left:18px;
      padding-right:0;
    }

    .grid2{
      display:grid;
      grid-template-columns:1fr 1fr;
      gap:10px;
    }

    .sep{
      height:1px;
      background: var(--line);
      margin:12px 0;
    }

    pre{
      white-space:pre-wrap;
      margin:8px 0 0 0;
    }

    .small{font-size:.9em}

    @media(max-width:800px){
      .grid2{grid-template-columns:1fr}
    }

    .qoyn-topbar{
      position: sticky;
      top: 0;
      z-index: 999;
      width: 100%;
      left: 0;
      right: 0;
      background: rgba(255,255,255,.92);
      backdrop-filter: blur(10px);
      box-shadow: var(--shadow);
      border-bottom: 1px solid rgba(0,0,0,.06);
    }

    .qoyn-topbar-inner{
      width: 100%;
      padding:14px 40px;
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:16px;
      direction:ltr;
    }

    .qoyn-left{
      display:flex;
      align-items:center;
      gap:18px;
      min-width:0;
    }

    .qoyn-logo{
      font-family:"Montserrat", sans-serif;
      font-weight:800;
      font-size:28px;
      color:var(--navy);
      letter-spacing:.5px;
      text-decoration:none;
      white-space:nowrap;
    }

    .qoyn-nav{
      display:flex;
      align-items:center;
      gap:12px;
      flex-wrap:wrap;
    }

    .qoyn-link{
      text-decoration:none;
      color:#111;
      font-weight:500;
      font-size:15px;
      padding:10px 14px;
      border-radius:999px;
      transition: color .2s ease, transform .2s ease, background .2s ease, font-weight .2s ease;
      white-space:nowrap;
      border:1px solid rgba(10,46,93,.22);
      background:#fff;
    }

    .qoyn-link:hover{
      color: var(--yellow);
      transform: translateY(-2px);
      font-weight:700;
    }

    .qoyn-link.logout:hover{
      background: var(--navy);
      color:#fff;
      border-color: var(--navy);
    }

    .topbar-logo{
      height:58px;
      width:auto;
      display:block;
      margin-left:auto;
      flex:0 0 auto;
    }

    .qoyn-right{
      display:flex;
      align-items:center;
      gap:40px;
    }

    .back-link{
      border:none !important;
      background:none !important;
      padding:0 !important;
    }

.phase3-nav-btn{
  color: var(--navy) !important;
  font-weight: 700 !important;
}

.phase3-nav-btn:hover{
  color: var(--yellow) !important;
}
.phase3-nav-btn{
  color: var(--navy) !important;
  font-weight: 700 !important;
}

.phase3-nav-btn:hover{
  color: var(--yellow) !important;
}
    .phase2-home{
      min-height:90vh;
      background: var(--homeLight);
      display:flex;
      align-items:center;
    }

    .phase2-home-inner{
      width: 100%;
      max-width: none;
      margin: 0;
      padding: 40px 76px;
      display:grid;
      grid-template-columns: .95fr 1.05fr;
      gap: 54px;
      align-items:center;
      direction:ltr;
    }

    .phase2-home-visual{
      display:flex;
      justify-content:flex-start;
      align-items:center;
      overflow:visible;
    }

    .phase2-visual-wrap{
      position:relative;
      width:min(100%, 560px);
      min-height:560px;
      display:flex;
      align-items:flex-end;
      justify-content:center;
      overflow:visible;
    }

    .phase2-visual-wrap .shape{
      position:absolute;
      border-radius:18px;
      transform: skewX(-24deg) rotate(-6deg);
      box-shadow: var(--shadow);
    }

    .phase2-visual-wrap .shape-yellow{
      width: 220px;
      height: 300px;
      left: 190px;
      top: 180px;
      background: var(--yellow);
      z-index: 1;
    }

    .phase2-visual-wrap .shape-navy{
      width: 270px;
      height: 330px;
      left: 90px;
      top: 110px;
      background: var(--navy);
      z-index: 2;
    }

    .person-frame{
      overflow: visible;
      display:block;
      position: relative;
    }

    .person-young{
      position:absolute;
      left: -200px;
      bottom: 0;
      width: 350px;
      max-width:none;
      height:auto;
      object-fit:contain;
      z-index: 3;
      pointer-events:none;
    }

    .phase2-home-content{
      text-align:left;
    }

    .phase2-home-title{
      margin:0 0 18px 0;
      font-family:"Montserrat", sans-serif;
      font-size:56px;
      line-height:1.08;
      font-weight:800;
      letter-spacing:-.6px;
      color:#111;
    }

    .phase2-home-title .yellow{
      color: var(--yellow);
      display:inline-block;
    }

    .phase2-home-title .navy{
      color: var(--navy);
      display:inline-block;
    }

    .phase2-home-text{
      margin:0;
      max-width:640px;
      font-size:15.5px;
      line-height:1.9;
      color:#111;
    }

    @media(max-width:980px){
      .phase2-home-inner{
        grid-template-columns: 1fr;
        gap: 30px;
        padding: 32px 22px;
      }

      .phase2-home-visual{
        justify-content:center;
        order:2;
        overflow:visible;
      }

      .phase2-home-content{
        order:1;
      }

      .phase2-home-title{
        font-size:40px;
      }

      .phase2-visual-wrap{
        width:min(100%, 470px);
        min-height:470px;
        overflow:visible;
      }

      .phase2-visual-wrap .shape-navy{
        width: 220px;
        height: 285px;
        left: 78px;
        top: 100px;
      }

      .phase2-visual-wrap .shape-yellow{
        width: 180px;
        height: 235px;
        left: 155px;
        top: 205px;
      }

      .person-young{
        width: 300px;
        left: -8px;
        bottom: 0;
      }
    }

    .overlay-image{
      position: absolute;
      top: -30px;
      left: 20px;
      width: 465px;
      height: auto;
      z-index: 5;
      object-fit: contain;
      pointer-events: none;
    }

    .coins-badge{
      position: absolute;
      top: 320px;
      right: 50px;
      display: flex;
      align-items: center;
      gap: 6px;
      padding: 8px 14px;
      border-radius: 999px;
      background: linear-gradient(
        90deg,
        rgba(255,255,255,0.45),
        rgba(112, 144, 175, 0.35)
      );
      backdrop-filter: blur(12px);
      border: 1px solid rgba(255,255,255,.4);
      box-shadow: 0 8px 20px rgba(0,0,0,.12);
      z-index: 6;
    }

    .coin-img{
      width: 35px;
      height: 35px;
      right: -10px;
      object-fit: contain;
      flex: 0 0 42px;
    }

    .coins-badge-text{
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      line-height: 1;
    }

    .coins-value{
      font-family: "Montserrat", sans-serif;
      font-weight: 900;
      font-size: 18px;
      color: #ffffff;
      letter-spacing: -.4px;
      text-shadow: 0 2px 8px rgba(0,0,0,.18);
    }

    .coins-label{
      font-family: "Poppins", sans-serif;
      font-weight: 600;
      font-size: 12px;
      margin-top: 2px;
      color: rgba(255,255,255,.95);
      text-shadow: 0 2px 8px rgba(0,0,0,.14);
    }

    .project-badge{
      position: absolute;
      top: 80px;
      right: 320px;
      display: flex;
      align-items: center;
      gap: 8px;
      padding: 8px 14px;
      border-radius: 999px;
      background: linear-gradient(
        90deg,
        rgba(191, 209, 236, 0.45),
        rgba(66, 112, 161, 0.35)
      );
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      border: 1px solid rgba(255,255,255,.4);
      box-shadow: 0 8px 20px rgba(0,0,0,.12);
      z-index: 6;
    }

    .project-main-icon{
      width: 40px;
      height: auto;
      max-height: 40px;
      object-fit: contain;
      flex: 0 0 40px;
    }

    .project-badge-text{
      display: flex;
      flex-direction: column;
      align-items: flex-start;
      line-height: 1;
    }

    .project-value{
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-family: "Montserrat", sans-serif;
      font-weight: 900;
      font-size: 16px;
      color: #fff;
      letter-spacing: -.3px;
      text-shadow: 0 2px 8px rgba(0,0,0,.12);
      white-space: nowrap;
    }

    .project-inline-icon{
      width: 28px;
      height: 28px;
      object-fit: contain;
      display: inline-block;
    }

    .phase2-divider{
      width:100%;
      height:8px;
      background: transparent;
    }

    .project-intro{
      position: relative;
      width: 100%;
      margin: 0;
      border-radius: 0;
      background: linear-gradient(135deg, #f8fafc 0%, #eef3f9 100%);
      padding: 58px 80px 50px;
      min-height: 52vh;
      display: flex;
      align-items: center;
      overflow: hidden;
    }

    .project-intro::before{
      content: "";
      position: absolute;
      top: -120px;
      right: -80px;
      width: 320px;
      height: 320px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(255,194,74,.20), transparent 68%);
      pointer-events: none;
    }

    .project-intro::after{
      content: "";
      position: absolute;
      left: -100px;
      bottom: -120px;
      width: 260px;
      height: 260px;
      border-radius: 50%;
      background: radial-gradient(circle, rgba(10,46,93,.10), transparent 70%);
      pointer-events: none;
    }

    .project-intro-layout{
      position: relative;
      z-index: 1;
      width: 100%;
      max-width: 1380px;
      margin: 0 auto;
      display: grid;
      grid-template-columns: 1.3fr .75fr;
      gap: 48px;
      align-items: start;
    }

    .project-copy-side{
      text-align: left;
      direction: ltr;
      padding-top: 6px;
    }

    .pageHero{
      text-align:left;
      padding: 0;
      margin: 0 0 14px 0;
    }

    .pageHero h1{
      margin:0;
      font-family:"Montserrat", sans-serif;
      font-weight:900;
      font-size:64px;
      line-height:1.03;
      color:#111;
      letter-spacing:-1px;
    }

    .pageHero h1 .navy{
      color:var(--navy);
    }

    .project-main-title{
      margin: 8px 0 16px 0;
      font-family:"Montserrat", sans-serif;
      font-weight:800;
      font-size:30px;
      line-height:1.18;
      color: var(--navy);
      letter-spacing:-.4px;
      text-align:left;
      max-width: 760px;
    }

    .project-main-desc{
      margin:0;
      max-width: 760px;
      font-size:18px;
      line-height:1.9;
      color:#243142;
      text-align:left;
    }

    .project-status-inline{
      margin: 14px 0 0 0;
      min-height: 24px;
      font-size: 14px;
      color: rgba(10,46,93,.72);
      text-align:left;
    }

    .project-meta-side{
      display:flex;
      justify-content:flex-end;
      align-items:flex-start;
    }

    #projectBox{
      width:100%;
      background: transparent !important;
      border: none !important;
      box-shadow: none !important;
      padding: 0 !important;
      margin: 0 !important;
    }

    .project-meta-layout{
      display:grid;
      grid-template-columns: 1fr 1fr;
      gap: 18px;
      align-items:start;
      width: 100%;
    }

    .project-meta-col,
    .project-stack-col{
      display:flex;
      flex-direction:column;
      gap:14px;
      align-items:stretch;
    }

    .project-meta-col .pill,
    .project-stack-col .pill,
    #pStack.stack-pills-vertical .pill{
      min-width: 100%;
    }

    .pill{
      display:flex;
      align-items:center;
      justify-content:center;
      min-height: 48px;
      padding: 14px 18px;
      border-radius: 18px;
      border: 1px solid rgba(10,46,93,.12);
      background: rgba(255,255,255,.72);
      backdrop-filter: blur(8px);
      color: var(--navy);
      font-weight:800;
      font-family:"Montserrat", sans-serif;
      font-size: 16px;
      text-align:center;
      box-shadow: 0 10px 24px rgba(10,46,93,.06);
      transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease;
    }

    .pill:hover{
      transform: translateY(-2px);
      box-shadow: 0 16px 30px rgba(10,46,93,.10);
      border-color: rgba(10,46,93,.22);
    }

    .stack-title-pill{
      background: var(--navy) !important;
      color: #fff !important;
      border-color: var(--navy) !important;
      box-shadow: 0 14px 30px rgba(10,46,93,.18);
    }

    #pStack.stack-pills-vertical{
      display:flex;
      flex-direction:column;
      gap:14px;
      align-items:stretch;
    }

    @media(max-width:1100px){
      .project-intro-layout{
        grid-template-columns: 1fr;
        gap: 28px;
      }

      .project-meta-side{
        justify-content:flex-start;
      }

      .pageHero h1{
        font-size:48px;
      }

      .project-main-title{
        font-size:25px;
      }
    }

    @media(max-width:700px){
      .project-intro{
        padding: 36px 20px 34px;
      }

      .pageHero h1{
        font-size:36px;
      }

      .project-main-title{
        font-size:22px;
      }

      .project-main-desc{
        font-size:16px;
        line-height:1.8;
      }

      .project-meta-layout{
        grid-template-columns: 1fr;
      }
    }

    .project-shell{
      width:100%;
      max-width:none;
      margin: 0;
      padding: 8px 0 0;
      background: transparent;
    }

    .project-meta .pill,
    .project-stack-row .pill{
      min-height: 44px;
      display:inline-flex;
      align-items:center;
      justify-content:center;
      padding: 10px 16px;
      border-radius:999px;
      border:1px solid rgba(10,46,93,.18);
      background: rgba(10,46,93,.06);
      color: var(--navy);
      font-weight:900;
      font-family:"Montserrat", sans-serif;
      box-shadow: none;
    }

    .stack-title-pill{
      background: rgba(10,46,93,.14) !important;
      color: var(--navy) !important;
    }

    .project-feature-grid{
      margin-top: 34px;
      width:100%;
      max-width:none;
      display:grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 22px;
      padding: 0 24px;
      background: transparent;
    }

    .project-feature-box{
      position: relative;
      padding: 28px 24px 24px;
      min-height: 260px;
      background: #ffffff;
      color: #111;
      text-align: left;
      display: flex;
      flex-direction: column;
      justify-content: flex-start;
      border-radius: 22px;
      border: 1px solid rgba(10,46,93,.08);
      box-shadow: 0 12px 30px rgba(10,46,93,.08);
      overflow: hidden;
      transition: transform .22s ease, box-shadow .22s ease, border-color .22s ease;
    }

    .project-feature-box:hover{
      transform: translateY(-6px);
      box-shadow: 0 18px 40px rgba(10,46,93,.14);
      border-color: rgba(10,46,93,.16);
    }

    .project-feature-box::before{
      content:"";
      position:absolute;
      top:0;
      left:0;
      right:0;
      height:8px;
      border-radius: 22px 22px 0 0;
    }

    .project-feature-box.navy:first-child::before{
      background: linear-gradient(90deg, #0A2E5D, #1E4E8C);
    }

    .project-feature-box.black::before{
      background: linear-gradient(90deg, #B8C7DB, #D9E3F0);
    }

    .project-feature-box.navy:last-child::before{
      background: linear-gradient(90deg, #F2C66D, #FFE2A8);
    }

    .project-feature-title{
      margin: 10px 0 16px 0;
      font-family:"Montserrat", sans-serif;
      font-weight: 800;
      font-size: 24px;
      line-height: 1.2;
      color: #0A2E5D !important;
      letter-spacing: -.2px;
      text-align: left;
    }

    .project-feature-content,
    .project-feature-content .muted,
    .project-feature-content .small,
    .project-feature-box.black .project-feature-content,
    .project-feature-box.black .muted,
    .project-feature-box.black .small{
      color: #1A1A1A !important;
      font-family:"Poppins", sans-serif;
      font-size: 15px;
      line-height: 1.75;
      text-align: left;
    }

    .project-feature-content ul{
      list-style: none;
      padding: 0;
      margin: 0;
    }

    .project-feature-content li{
      position: relative;
      padding-left: 18px;
      margin: 8px 0;
      line-height: 1.6;
    }

    .project-feature-content li::before{
      content: "•";
      position: absolute;
      left: 0;
      top: 0;
      color: #0A2E5D;
      font-size: 18px;
      line-height: 1.2;
    }

    .project-feature-box::after{
      content:"";
      position:absolute;
      width:140px;
      height:140px;
      right:-35px;
      bottom:-35px;
      border-radius:50%;
      background: rgba(10,46,93,.04);
      pointer-events:none;
    }

    .project-feature-box.black::after{
      background: rgba(185,199,219,.20);
    }

    .project-feature-box.navy:last-child::after{
      background: rgba(242,198,109,.16);
    }

    @media(max-width:980px){
      .project-feature-grid{
        grid-template-columns: 1fr;
        gap: 18px;
        padding: 0 18px;
      }

      .project-feature-box{
        min-height: auto;
      }

      .project-feature-title{
        font-size: 22px;
      }
    }

    .milestones-section{
      background: transparent;
      margin-top: 34px;
      padding: 8px 18px 6px;
    }

    .milestones-head{
      text-align:center;
      margin-bottom: 22px;
    }

    .milestones-head h3{
      margin:0 0 8px 0;
      font-family:"Montserrat", sans-serif;
      font-weight:800;
      font-size: 34px;
      color: var(--navy);
      letter-spacing:-.4px;
    }

    .milestones-head .muted{
      font-size:14px;
    }

    #milestones{
      width:100%;
      max-width:none;
      margin:0;
      padding:0 40px;
      display:grid;
      grid-template-columns: repeat(3, 1fr);
      gap:26px;
      align-items:stretch;
    }

    .milestone{
      margin-top: 0;
      padding:18px;
      border-radius:18px;
      position: relative;
      overflow: hidden;
      background: linear-gradient(135deg, #ffffff 0%, #f1f4f9 100%);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(0,0,0,0.08);
      box-shadow: 0 10px 30px rgba(0,0,0,.06);
      min-height: 220px;
    }

    .milestone::before{
      content: "";
      position: absolute;
      inset: 0;
      border-radius:18px;
      background: radial-gradient(circle at top right, rgba(255,200,100,0.15), transparent 60%);
      pointer-events: none;
    }

    @media(max-width:1000px){
      #milestones{
        grid-template-columns: repeat(2, 1fr);
      }
    }

    @media(max-width:600px){
      #milestones{
        grid-template-columns: 1fr;
      }
    }

    .milestone .row{
      justify-content: space-between;
      align-items: center;
      gap: 10px;
    }

    .milestone ul{
      margin: 8px 0 0 0;
      padding-left: 18px;
    }

    .milestone b{
      line-height: 1.4;
    }

    .project-bottom-boxes{
      max-width: none;
      width: 100%;
      margin: 34px 0 0 0;
      padding: 42px 24px 36px;
      background: #E3E7EC;
    }

    @media(max-width:980px){
      .pageHero h1{ font-size:40px; }
      .project-main-title{ font-size:24px; }

      .project-feature-grid{
        grid-template-columns: 1fr;
        gap: 0;
      }

      .project-feature-box{
        min-height:auto;
      }
    }

    @media(max-width:700px){
      .pageHero h1{ font-size:34px; }
      .project-main-title{ font-size:22px; }
    }

    .heroCard{
      background: var(--navy) !important;
      border:1px solid rgba(255,255,255,.12) !important;
      box-shadow: 0 18px 50px rgba(0,0,0,.12) !important;
    }

    .heroText{
      color:#fff;
      text-align: center;
    }

    .heroStrong{
      font-family:"Montserrat", sans-serif;
      font-weight:900;
      font-size:18px;
      line-height:1.6;
      text-align:center;
    }

    .heroSub{
      margin-top:8px;
      font-family:"Poppins", sans-serif;
      font-weight:500;
      font-size:14.5px;
      opacity:.92;
      line-height:1.7;
    }

    .heroStatus{
      color: rgba(255,255,255,.92);
      font-size:14px;
      text-align:center;
    }

    .milestone b,
    .milestone .title,
    .milestone h4,
    .milestone h3{
      color: var(--navy) !important;
    }

    #submitBox h3::after{
      content:"";
      display:block;
      width:72px;
      height:5px;
      margin-top:12px;
      border-radius:999px;
      background: linear-gradient(90deg, var(--navy), var(--yellow));
    }

    .no-border{
      border: none !important;
      background: transparent !important;
      border-radius: 0 !important;
      box-shadow: none !important;
      padding: 0 !important;
    }

    .no-border:hover{
      color: var(--yellow);
      background: transparent !important;
      transform: translateY(-2px);
    }

    /* ===== FINAL QOYN PHASE 2 EXACT DESIGN OVERRIDES ===== */
    :root{--q-navy:#082f63;--q-yellow:#ffc247;--q-bg:#f4f7fc;--q-text:#0a1833;--q-shadow:0 16px 38px rgba(8,47,99,.10)}
    html,body{background:#f4f7fc !important;color:var(--q-text) !important;overflow-x:hidden} body{font-family:"Poppins",system-ui,-apple-system,"Segoe UI",Arial,sans-serif !important} h1,h2,h3,h4,b,.qoyn-logo,.pill,.btn{font-family:"Montserrat",sans-serif !important}
    .qoyn-topbar{position:sticky!important;top:0;z-index:1000;width:100%;background:#fff!important;border:0!important;border-bottom:1px solid rgba(10,46,93,.08)!important;box-shadow:0 8px 26px rgba(10,46,93,.05)!important;border-radius:0!important}.qoyn-topbar-inner{height:66px!important;padding:0 42px!important;display:flex;align-items:center;justify-content:space-between}.qoyn-logo{font-size:30px!important;font-weight:900!important;letter-spacing:.5px!important;color:var(--q-navy)!important}.qoyn-right{gap:30px!important;align-items:center!important}.qoyn-link{border:0!important;background:transparent!important;box-shadow:none!important;color:#111827!important;font-size:14px!important;font-weight:500!important;padding:8px 6px!important;border-radius:0!important}.qoyn-link:hover{color:var(--q-navy)!important;transform:none!important}.phase3-nav-btn{position:relative;color:var(--q-navy)!important;font-weight:800!important}.phase3-nav-btn::after{content:"";position:absolute;left:50%;bottom:-10px;width:36px;height:4px;border-radius:99px;background:var(--q-yellow);transform:translateX(-50%)}.qoyn-link.logout{border:1px solid rgba(10,46,93,.16)!important;border-radius:999px!important;padding:10px 24px!important;background:#fff!important;font-weight:600!important}.qoyn-link.logout:hover{background:var(--q-navy)!important;color:#fff!important}.back-link{padding:8px 6px!important;color:#111827!important}.topbar-logo{height:50px!important;margin-left:0!important}
    .phase2-home{min-height:430px!important;background:linear-gradient(120deg,#edf3fd 0%,#f7faff 58%,#edf4ff 100%)!important;position:relative;overflow:hidden;align-items:stretch!important;border-bottom:1px solid rgba(10,46,93,.08)}.phase2-home::before{content:"";position:absolute;left:-120px;top:-160px;width:460px;height:460px;border-radius:50%;background:rgba(225,235,250,.9)}.phase2-home::after{content:"";position:absolute;right:-65px;top:5px;width:300px;height:300px;border-radius:50%;border:1px solid rgba(10,46,93,.23);opacity:.65}.phase2-home-inner{max-width:1280px!important;margin:0 auto!important;padding:0 48px!important;grid-template-columns:530px 1fr!important;gap:72px!important;min-height:430px!important;position:relative;z-index:2}.phase2-home-visual{height:430px!important;align-items:flex-end!important;justify-content:center!important}.phase2-visual-wrap{width:520px!important;min-height:430px!important;height:430px!important}.phase2-visual-wrap .shape-navy{width:245px!important;height:335px!important;left:145px!important;top:78px!important;border-radius:18px!important;background:var(--q-navy)!important;box-shadow:none!important}.phase2-visual-wrap .shape-yellow{width:175px!important;height:265px!important;left:275px!important;top:146px!important;border-radius:18px!important;background:var(--q-yellow)!important;box-shadow:none!important}.person-young{left:-125px!important;bottom:-4px!important;width:330px!important;z-index:4!important}.overlay-image{left:60px!important;top:6px!important;width:390px!important;z-index:5!important}.coins-badge{top:286px!important;right:18px!important;background:#fff!important;border:1px solid rgba(10,46,93,.12)!important;box-shadow:0 10px 24px rgba(10,46,93,.18)!important;padding:9px 16px!important}.coin-img{width:38px!important;height:38px!important;flex:0 0 38px!important}.coins-value{color:var(--q-navy)!important;text-shadow:none!important;font-size:17px!important}.coins-label{color:var(--q-text)!important;text-shadow:none!important;font-size:11px!important}.project-badge{top:76px!important;right:305px!important;background:linear-gradient(180deg,#243a5e,#091f43)!important;color:#fff!important;border:0!important;box-shadow:0 12px 24px rgba(10,46,93,.24)!important;padding:10px 18px!important}.project-main-icon{width:34px!important;max-height:34px!important}.project-value{font-size:17px!important;color:#fff!important;text-shadow:none!important}.phase2-home-content{padding-top:30px!important}.phase2-home-title{font-size:52px!important;line-height:1.10!important;margin:0 0 18px!important;letter-spacing:-1.3px!important;color:#111!important}.phase2-home-title .navy{color:var(--q-navy)!important}.phase2-home-title::after{content:"";display:block;width:54px;height:4px;border-radius:99px;background:var(--q-yellow);box-shadow:26px 0 0 -9px var(--q-navy);margin-top:20px}.phase2-home-text{font-size:15px!important;line-height:1.75!important;max-width:560px!important;color:#222!important}
    .phase2-divider{display:none!important}.project-intro{min-height:0!important;padding:40px 80px 34px!important;background:#f7f9fd!important;border-bottom:1px solid rgba(10,46,93,.08)}.project-intro::before{left:-140px!important;right:auto!important;top:-70px!important;width:260px!important;height:260px!important;background:var(--q-navy)!important;border-radius:0 0 100% 0!important;opacity:1!important}.project-intro::after{right:-60px!important;left:auto!important;bottom:-85px!important;width:260px!important;height:200px!important;background:rgba(10,46,93,.05)!important;border-radius:80% 0 0 0!important}.project-intro-layout{max-width:1080px!important;grid-template-columns:1.15fr .95fr!important;gap:38px!important;align-items:center!important}.pageHero h1{font-size:40px!important;line-height:1.12!important;color:#111!important}.pageHero h1 .navy{color:#1c5799!important}.project-main-title{font-size:22px!important;margin:10px 0 10px!important;color:var(--q-navy)!important}.project-main-title::after{content:"";display:block;width:42px;height:3px;background:var(--q-yellow);border-radius:99px;margin-top:9px}.project-main-desc{font-size:14px!important;line-height:1.75!important;color:#20242c!important;max-width:470px!important}.project-status-inline{display:none!important}.project-meta-side{border-left:1px dashed rgba(10,46,93,.28);border-right:1px dashed rgba(10,46,93,.28);padding:0 30px!important}.project-meta-layout{grid-template-columns:1fr .85fr!important;gap:34px!important}.project-meta-col .pill,.project-stack-col .pill,#pStack.stack-pills-vertical .pill{min-height:56px!important;border-radius:14px!important;background:#fff!important;color:var(--q-navy)!important;border:0!important;box-shadow:0 8px 24px rgba(10,46,93,.08)!important;font-size:14px!important;justify-content:flex-start!important;gap:10px!important;padding:12px 24px!important}.project-meta-col .pill::before{content:"🪙";font-size:22px;line-height:1;margin-right:8px}.project-meta-col .pill:nth-child(2)::before{content:"📋"}.project-meta-col .pill:nth-child(3)::before{content:"🎖️"}.project-stack-col .stack-title-pill{background:var(--q-navy)!important;color:#fff!important;justify-content:center!important;border-radius:12px 12px 5px 5px!important;min-height:40px!important;font-size:14px!important;box-shadow:none!important}#pStack.stack-pills-vertical{gap:10px!important}#pStack.stack-pills-vertical .pill::before{content:"";display:inline-block;width:30px;height:30px;border-radius:8px;background:rgba(255,194,74,.18);margin-right:8px}
    .project-shell{background:#f4f7fc!important;padding-top:18px!important}.project-feature-grid{max-width:1140px!important;margin:0 auto 20px!important;padding:0 28px!important;grid-template-columns:repeat(3,1fr)!important;gap:22px!important}.project-feature-box{min-height:300px!important;border-radius:16px!important;background:#fff!important;border:1px solid rgba(10,46,93,.08)!important;box-shadow:0 10px 28px rgba(10,46,93,.08)!important;padding:32px 28px 24px!important}.project-feature-box::before{height:8px!important;border-radius:16px 16px 0 0!important}.project-feature-box.navy:first-child::before,.project-feature-box.black::before{background:linear-gradient(90deg,#0a2e5d,#2364a5)!important}.project-feature-box.navy:last-child::before{background:linear-gradient(90deg,#ffc24a,#ffe1a1)!important}.project-feature-title{font-size:22px!important;display:flex;align-items:center;gap:14px;margin:0 0 20px!important}.project-feature-title::before{content:"";display:inline-flex;width:48px;height:48px;border-radius:50%;background:var(--q-navy);box-shadow:0 6px 16px rgba(10,46,93,.18)}.project-feature-box:last-child .project-feature-title::before{background:var(--q-yellow)}.project-feature-content,.project-feature-content li{font-size:13.5px!important;color:#111!important;line-height:1.55!important}.project-feature-content li::before{color:var(--q-navy)!important}.project-feature-box:last-child .project-feature-content li::before{color:var(--q-yellow)!important}
    .milestones-section{position:relative;background:#f6f9ff!important;margin-top:10px!important;padding:42px 46px 54px!important;overflow:hidden}.milestones-section::before{content:"";position:absolute;left:-80px;top:-120px;width:260px;height:260px;background:var(--q-navy);border-radius:0 0 100% 0}.milestones-section::after{content:"";position:absolute;right:-40px;top:26px;width:180px;height:180px;background:radial-gradient(circle,var(--q-yellow) 0 8px,transparent 9px),radial-gradient(circle,rgba(10,46,93,.16) 0 1px,transparent 2px);background-size:90px 90px,14px 14px;opacity:.9}.milestones-head{position:relative;z-index:1;margin-bottom:34px!important}.milestones-head h3{font-size:46px!important;color:var(--q-navy)!important;display:inline-flex;align-items:center;gap:18px}.milestones-head h3::before{content:"🪙";font-size:52px;filter:drop-shadow(0 8px 12px rgba(10,46,93,.12))}.milestones-head h3::after{content:"";display:block;position:absolute;left:50%;bottom:-18px;width:34px;height:4px;border-radius:99px;background:var(--q-yellow);transform:translateX(-50%)}.milestones-head .muted{font-size:15px!important;color:#4b5563!important}#milestones{counter-reset:ms;position:relative;z-index:1;max-width:1240px!important;margin:0 auto!important;padding:0!important;display:grid!important;grid-template-columns:repeat(12,1fr)!important;gap:36px 42px!important;align-items:start!important}#milestones .milestone{grid-column:span 4;background:transparent!important;border:0!important;box-shadow:none!important;border-radius:0!important;padding:0 0 0 78px!important;min-height:190px!important;overflow:visible!important}#milestones .milestone:nth-child(n+4){grid-column:span 3}#milestones .milestone::before{content:""!important;position:absolute!important;left:0!important;top:0!important;width:58px!important;height:58px!important;border-radius:50%!important;background:var(--q-navy)!important;box-shadow:0 0 0 7px #fff,0 9px 20px rgba(10,46,93,.18)!important}#milestones .milestone::after{content:"";position:absolute;left:calc(100% + 18px);top:0;width:1px;height:160px;background:rgba(10,46,93,.14)}#milestones .milestone:nth-child(3)::after,#milestones .milestone:nth-child(7)::after{display:none}#milestones .milestone .row{display:block!important}#milestones .milestone b{font-size:16px!important;color:var(--q-navy)!important;line-height:1.35!important}#milestones .milestone .row>b::before{content:counter(ms,decimal-leading-zero);counter-increment:ms;display:inline-flex;align-items:center;justify-content:center;width:23px;height:20px;border-radius:4px;background:#1d66c0;color:#fff;font-size:12px;margin-right:10px;vertical-align:2px}#milestones .milestone .pill{display:inline-flex!important;min-height:30px!important;padding:5px 16px!important;border-radius:999px!important;background:#fff9ec!important;border:1px solid rgba(255,194,74,.35)!important;box-shadow:none!important;color:var(--q-navy)!important;font-size:13px!important;margin:10px 0 12px!important}#milestones .milestone .pill::before{content:"🪙";margin-right:8px}#milestones .milestone .muted,#milestones .milestone li{font-size:12.5px!important;line-height:1.55!important;color:#303846!important}#milestones .milestone ul{padding-left:18px!important}#milestones .milestone li{margin:5px 0!important}
    .project-bottom-boxes{position:relative;background:#fff!important;margin:0!important;padding:70px 0 70px!important;overflow:hidden}.project-bottom-boxes::before{content:"";position:absolute;right:-80px;top:-70px;width:320px;height:260px;border-radius:0 0 0 100%;background:rgba(232,239,251,.8);border-left:1px solid rgba(10,46,93,.25)}.project-bottom-boxes::after{content:"";position:absolute;left:-140px;bottom:-140px;width:280px;height:280px;border-radius:50%;background:radial-gradient(circle at 70% 30%,var(--q-yellow) 0 11px,transparent 12px),radial-gradient(circle,rgba(10,46,93,.10) 0 1px,transparent 2px);background-size:120px 120px,13px 13px}#submitBox{display:block;position:relative;z-index:1;max-width:1040px!important;margin:0 auto!important;padding:0 28px!important;background:transparent!important;border:0!important;box-shadow:none!important}#submitBox h3{font-size:48px!important;line-height:1.05!important;color:var(--q-navy)!important;margin:0 0 42px!important;letter-spacing:-1px!important}#submitBox h3::after{width:96px!important;height:6px!important;background:linear-gradient(90deg,var(--q-yellow) 0 82%,transparent 82% 100%)!important;box-shadow:106px 0 0 -50px var(--q-yellow)}#submitBox label{position:relative;display:block!important;margin:28px 0 10px 78px!important;color:var(--q-text)!important;font-size:18px!important;font-weight:800!important}#submitBox label::before{content:"🔗";position:absolute;left:-78px;top:-12px;width:54px;height:54px;border-radius:50%;display:flex;align-items:center;justify-content:center;border:1px solid rgba(10,46,93,.12);background:#fff;color:var(--q-navy);font-size:25px;box-shadow:0 6px 18px rgba(10,46,93,.04)}#submitBox label:nth-of-type(2)::before{content:"🗂️"}#submitBox label:nth-of-type(3)::before{content:"💬"}#submitBox input,#submitBox textarea{display:block!important;margin-left:78px!important;width:calc(100% - 78px)!important;border-radius:12px!important;border:1px solid rgba(10,46,93,.18)!important;background:#fff!important;font-size:18px!important;color:#111827!important;padding:18px 20px!important;box-shadow:none!important}#submitBox input::placeholder,#submitBox textarea::placeholder{color:#8b94a3!important}#submitBox textarea{min-height:118px!important;resize:vertical}#submitBox input[type="file"]{border:2px dashed rgba(10,46,93,.28)!important;padding:34px 30px!important;background:linear-gradient(90deg,#fff,#fbfdff)!important;min-height:118px;color:#111!important}#submitBox .muted.small{margin-left:78px!important;color:#697386!important;font-size:14px!important}#submitBtn{margin-left:0!important;margin-top:28px!important;border-radius:14px!important;font-size:22px!important;padding:18px 34px!important;min-width:220px!important;background:var(--q-navy)!important;box-shadow:0 16px 28px rgba(10,46,93,.22)!important}#submitBtn::before{content:"➤";margin-right:14px;font-size:22px}#resultBox{max-width:1040px!important;margin:38px auto 0!important;padding:0 28px!important}
    @media(max-width:1100px){.phase2-home-inner{grid-template-columns:1fr!important;height:auto!important;padding:30px 22px!important;gap:10px!important}.phase2-home-visual{order:1;height:360px!important}.phase2-home-content{order:2;padding-top:0!important}.phase2-home-title{font-size:40px!important}.project-intro{padding:34px 22px!important}.project-intro-layout{grid-template-columns:1fr!important}.project-meta-side{border:0!important;padding:0!important}.project-feature-grid{grid-template-columns:1fr!important}#milestones{grid-template-columns:1fr!important}.milestones-section{padding:36px 22px!important}#milestones .milestone{grid-column:auto!important}#milestones .milestone::after{display:none!important}}
    @media(max-width:760px){.qoyn-topbar-inner{padding:0 18px!important}.qoyn-right{gap:10px!important}.qoyn-link{font-size:12px!important}.topbar-logo{height:42px!important}.project-meta-layout{grid-template-columns:1fr!important}.pageHero h1,#submitBox h3{font-size:34px!important}#submitBox label,#submitBox input,#submitBox textarea,#submitBox .muted.small{margin-left:0!important;width:100%!important}#submitBox label::before{position:static;margin:0 0 12px}}
    /* ===== END FINAL QOYN OVERRIDES ===== */

  </style>
</head>
<body>

  <div class="qoyn-topbar">
    <div class="qoyn-topbar-inner">
      <a href="index.php" class="qoyn-logo">QOYN</a>

      <div class="qoyn-right">
  <a href="student-dashboard.php#home" class="qoyn-link no-border">Home</a>
  <a href="#project-intro" class="qoyn-link no-border">Your Project</a>

  <a id="goPhase3TopBtn" href="my_capstone.php" class="qoyn-link no-border phase3-nav-btn" style="display:none;">
    Go to Phase3
  </a>

  <a href="index.php" class="qoyn-link back-link" data-i18n="back">Back</a>
<a href="#" id="logoutBtn" class="qoyn-link logout" data-i18n="logout">Logout</a>
  <img src="uploads/MONKEY.png" class="topbar-logo" alt="Logo">
</div>
    </div>
  </div>

 

  <section class="phase2-home">
    <div class="phase2-home-inner">
      <div class="phase2-home-visual">
        <div class="phase2-visual-wrap">
          <div class="shape shape-yellow"></div>

          <div class="shape shape-navy person-frame">
            <img class="person-young" src="uploads/.png" alt="">
          </div>

          <img class="overlay-image" src="uploads/qQ.png" alt="">

          <div class="coins-badge">
            <img src="uploads/qoinn.png" class="coin-img" alt="">
            <div class="coins-badge-text">
              <span class="coins-value">+10,000</span>
              <span class="coins-label">coins</span>
            </div>

            <div class="project-badge">
              <img src="uploads/proo.png" class="project-main-icon" alt="">
              <div class="project-badge-text">
                <span class="project-value">
                  first project
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <div class="phase2-home-content">
        <h1 class="phase2-home-title">
          <span data-i18n="congratulations">Congratulations!</span><br>
          <span class="navy" data-i18n="moved_to_phase2">You’ve moved to Phase 2.</span>
        </h1>
        <p class="phase2-home-text" data-i18n="phase2_intro_text">
          During this phase, you will focus on completing your individual project.
          Successfully finish your tasks and collect 20,000 coins to unlock the next stage
          and join the major project.
        </p>
      </div>
    </div>
  </section>

  <div class="phase2-divider"></div>

  <section id="project-intro" class="project-intro">
    <div class="project-intro-layout">
      <div class="project-copy-side">
        <div class="pageHero">
          <h1><span data-i18n="phase2">Phase2</span> - <span class="navy" data-i18n="your_project">Your Project</span></h1>
        </div>

        <h2 id="pTitle" class="project-main-title">ML Engine Project</h2>

        <p id="pDesc" class="project-main-desc">
          Develop an end-to-end machine learning pipeline using Python and various libraries, including data preprocessing, feature engineering, model training, and deployment.
        </p>

        <div id="status" class="project-status-inline" data-i18n="loading_project">Loading project...</div>
      </div>

      <div class="project-meta-side">
        <div id="projectBox" style="display:none">
          <div class="project-meta-layout">
            <div class="project-meta-col">
              <span class="pill"><span data-i18n="project_coins">Project Coins</span>: <b id="pCoins"></b></span>
              <span class="pill"><span data-i18n="project_id">Project ID</span>: <b id="pId"></b></span>
              <span class="pill"><span data-i18n="pass_score">Pass Score</span>: <b id="pPass"></b></span>
            </div>

            <div class="project-stack-col">
              <span class="pill stack-title-pill" data-i18n="suggested_stack">Suggested Stack</span>
              <div id="pStack" class="stack-pills-vertical"></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <div class="project-shell">
    <div class="project-feature-grid">
      <div class="project-feature-box navy">
        <h3 class="project-feature-title" data-i18n="deliverables">Deliverables</h3>
        <div id="pDeliverables" class="project-feature-content"></div>
      </div>

      <div class="project-feature-box black">
        <h3 class="project-feature-title" data-i18n="must_have">Must-have</h3>
        <div id="pMust" class="project-feature-content"></div>
      </div>

      <div class="project-feature-box navy">
        <h3 class="project-feature-title" data-i18n="nice_to_have">Nice-to-have</h3>
        <div id="pNice" class="project-feature-content"></div>
      </div>
    </div>

    <div class="milestones-section">
      <div class="milestones-head">
        <h3 data-i18n="coins_distribution">Coins Distribution</h3>
        <div class="muted" data-i18n="milestones_note">Each milestone has a clear deliverable + an acceptance checklist.</div>
      </div>

      <div id="milestones"></div>
    </div>
  </div>

  <div class="project-bottom-boxes">
    <div id="submitBox" class="card" style="display:none">
      <h3 data-i18n="submit_project">Submit the Project</h3>

      <label class="muted" data-i18n="repo_link_optional">GitHub/GitLab Link (optional if you uploaded a ZIP)</label>
      <input id="repoUrl" data-i18n-placeholder="repo_placeholder" placeholder="https://github.com/username/repo" />

      <label class="muted" style="display:block;margin-top:10px" data-i18n="upload_zip_optional">Upload ZIP (optional if you provided a repo)</label>
      <input id="zipFile" type="file" accept=".zip" />

      <label class="muted" style="display:block;margin-top:10px" data-i18n="notes_demo_run">Notes + Demo Video Link + Run Instructions</label>
      <textarea id="notes" data-i18n-placeholder="notes_placeholder" placeholder="How do I run the project? Demo link? Any notes?"></textarea>

      <button class="btn btn-primary" id="submitBtn" style="margin-top:12px" data-i18n="submit_project_for_review">Submit the Project for Review</button>
      <div class="muted small" style="margin-top:8px" data-i18n="submit_note">Note: You must upload a ZIP file or provide a repository link.</div>
    </div>

    <div id="resultBox" class="card" style="display:none">
      <h3 data-i18n="review_result">Review Result</h3>
      <div id="resMeta" class="muted"></div>
      <p id="resFeedback"></p>
      <div id="resFixes"></div>
    </div>
  </div>

<script>
  let REVIEW_MODE = "ai";

  const API_BASE = "../utbn-backend/api";
  let PROJECT_ID = null;
  let BASE_COINS = 2000;
  let MILESTONES = [];
  const PHASE3_REQUIRED_COINS = 20000;

  function el(id){ return document.getElementById(id); }
  function esc(s){ return (s ?? "").toString().replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

  function listToHtml(arr){
    if(!Array.isArray(arr) || arr.length===0) return '<span class="muted">' + t("dash") + '</span>';
    return '<ul>' + arr.map(x=>`<li>${esc(x)}</li>`).join('') + '</ul>';
  }

  function setPhase3CtaVisible(total){
  const btn = el("goPhase3TopBtn");
  if(!btn) return;
  btn.style.display = Number(total) >= PHASE3_REQUIRED_COINS ? "inline-flex" : "none";
}

  async function loadPhase3Cta(){
    try{
      const coins = await fetch(`${API_BASE}/coins.php?_t=${Date.now()}`, {credentials:"include"});
      const j = await coins.json();
      const total = parseInt(j.coins_total || "0", 10);
      setPhase3CtaVisible(total);
    }catch(e){
      console.error("phase3 cta error", e);
    }
  }

  function renderProject(payload){
    const j = payload || {};
    const p = j.project || {};

    PROJECT_ID = j.project_id ?? PROJECT_ID;
    BASE_COINS = j.base_coins ?? BASE_COINS;

    el("projectBox").style.display = "";
    el("submitBox").style.display = "";

    el("status").textContent = "";
    el("pId").textContent = PROJECT_ID ?? "-";
    el("pCoins").textContent = BASE_COINS ?? 2000;
    el("pPass").textContent = p.pass_score ?? 70;
    el("pTitle").textContent = p.title || t("project");
    el("pDesc").textContent = p.description || "";

    const stack = Array.isArray(p.stack) ? p.stack : [];
    el("pStack").innerHTML = stack.length ? stack.map(x=>`<span class="pill">${esc(x)}</span>`).join('') : '<span class="muted">' + t("dash") + '</span>';
    el("pStack").className = "stack-pills-vertical";

    el("pDeliverables").innerHTML = listToHtml(p.deliverables);
    const scope = p.scope || {};
    el("pMust").innerHTML = listToHtml(scope.must_have);
    el("pNice").innerHTML = listToHtml(scope.nice_to_have);

    MILESTONES = Array.isArray(p.milestones) ? p.milestones : (Array.isArray(p.tasks) ? p.tasks : []);

    const box = el("milestones");
    box.innerHTML = "";
    MILESTONES.forEach(m=>{
      const title = m.title || m.question || `${t("milestone")} #${m.id ?? ""}`;
      const coins = m.coins ?? "";
      const deliverable = m.deliverable || m.expected || "";
      const acceptance = Array.isArray(m.acceptance) ? m.acceptance : [];

      const div = document.createElement("div");
      div.className = "milestone";
      div.innerHTML = `
        <div class="row" style="justify-content:space-between;align-items:center">
          <b>${esc(title)}</b>
          <span class="pill">${esc(coins)} ${t("coins")}</span>
        </div>
        ${deliverable ? `<div class="muted" style="margin-top:8px"><b>${t("deliverable")}:</b> ${esc(deliverable)}</div>` : ""}
        ${acceptance.length ? `
          <div style="margin-top:10px">
            <b>${t("acceptance_checklist")}</b>
            <ul>${acceptance.map(a=>`<li>${esc(a)}</li>`).join("")}</ul>
          </div>` : ""}
      `;
      box.appendChild(div);
    });
  }

  async function loadProject(){
    try{
      const cached = localStorage.getItem("phase2_cached_project");
      if(cached){
        const payload = JSON.parse(cached);
        renderProject(payload);
      } else {
        el("status").textContent = t("loading_or_generating_project");
      }
    }catch(e){
      el("status").textContent = t("loading_or_generating_project");
    }

    let r;
    try{
      r = await fetch(`${API_BASE}/phase2_get_or_create_project.php`, {credentials:"include"});
    }catch(err){
      el("status").textContent = t("api_fetch_failed");
      console.error(err);
      return;
    }

    let j;
    try{
      j = await r.json();
    }catch(e){
      el("status").textContent = t("api_non_json");
      return;
    }

    if(!j.ok){
      el("status").textContent = "";
      return;
    }

    localStorage.setItem("phase2_cached_project", JSON.stringify(j));
    renderProject(j);
  }

  async function loadLastSubmission(){
    try{
      if(!PROJECT_ID) return;
      const r = await fetch(`${API_BASE}/phase2_status.php?project_id=${PROJECT_ID}&_t=${Date.now()}`, {credentials:"include"});
      const j = await r.json();
      if(!j.ok || !j.has) return;

      el("resultBox").style.display = "";
      const s = j.submission || {};

      if (s.status === "awaiting_company") {
        el("resultBox").style.display = "";
        el("resMeta").innerHTML = `
          <div style="margin-bottom:10px">${t("sent_to_company_waiting")}</div>
          <span class="pill">${t("status")}: <b>awaiting_company</b></span>
          <span class="pill">${t("submission_id")}: <b>${s.id}</b></span>
        `;
        el("resFeedback").textContent = t("waiting_company_review");
        el("resFixes").innerHTML = "";
        return;
      }

      const decision = s.decision || "";
      const cls = (decision === "PASS") ? "ok" : (decision === "FAIL" ? "bad" : "");

      const awarded = Number(s.coins_awarded ?? 0);
      const total   = Number(s.coins_total ?? 0);

      setPhase3CtaVisible(total);

      let coinMsg = "";
      if (decision === "PASS") {
        coinMsg = awarded > 0
          ? `${t("last_submit_added")} <b>${awarded}</b> ${t("coins")}.`
          : `${t("last_submit_passed_no_coins")}`;
      } else {
        coinMsg = `${t("last_submit_not_successful")}`;
      }

      el("resMeta").innerHTML = `
        <div style="margin-bottom:10px">${coinMsg}</div>
        <span class="pill">${t("score")}: <b>${s.score}</b></span>
        <span class="pill">${t("decision")}: <b class="${cls}">${decision}</b></span>
        <span class="pill">${t("coins_added")}: <b>${awarded}</b></span>
        <span class="pill">${t("coins_total")}: <b>${total}</b></span>
        <span class="pill">${t("submission_id")}: <b>${s.id}</b></span>
      `;
      el("resFeedback").textContent = s.feedback || "";
      const fixes = Array.isArray(s.fixes) ? s.fixes : [];
      el("resFixes").innerHTML = fixes.length
        ? "<h4>" + t("suggested_fixes") + "</h4><ul>" + fixes.map(x=>`<li>${esc(x)}</li>`).join("") + "</ul>"
        : "";

    }catch(e){
      console.error(e);
    }
  }

  async function submitProject(){
    if(!PROJECT_ID){ alert(t("no_project")); return; }

    const repo_url = (el("repoUrl").value || "").trim();
    const notes = (el("notes").value || "").trim();
    const f = el("zipFile").files[0];

    if(!repo_url && !f){ alert(t("must_upload_zip_or_repo")); return; }

    const fd = new FormData();
    fd.append("project_id", String(PROJECT_ID));
    fd.append("repo_url", repo_url);
    fd.append("notes", notes);
    fd.append("review_mode", REVIEW_MODE);
    if(f) fd.append("artifact", f);
    fd.append("review_mode", REVIEW_MODE);

    el("submitBtn").disabled = true;
    el("submitBtn").textContent = (REVIEW_MODE === "company") ? t("sending_to_company") : t("reviewing");

    try{
      const r = await fetch(`${API_BASE}/phase2_submit_project.php`, {
        method:"POST",
        credentials:"include",
        body: fd
      });
      const j = await r.json();
      if(!j.ok){ alert(t("error") + ": " + (j.error || "UNKNOWN")); return; }

      if (j.mode === "company" || j.status === "awaiting_company") {
        el("resultBox").style.display = "";
        el("resMeta").innerHTML = `
          <div style="margin-bottom:10px">${t("sent_project_to_company")}</div>
          <span class="pill">${t("status")}: <b>awaiting_company</b></span>
          <span class="pill">${t("submission_id")}: <b>${j.submission_id}</b></span>
        `;
        el("resFeedback").textContent = j.message || t("waiting_company_review");
        el("resFixes").innerHTML = "";
        return;
      }

      el("resultBox").style.display = "";
      const decision = j.decision || "";
      const cls = (decision === "PASS") ? "ok" : (decision === "FAIL" ? "bad" : "");

      const awarded = Number(j.coins_awarded ?? 0);
      const total   = Number(j.coins_total ?? 0);
      const prev    = Number(j.prev_best_total ?? 0);
      const bestNow = Number(j.new_best_total ?? Math.max(prev, total));

      setPhase3CtaVisible(bestNow);

      let coinMsg = "";
      if (decision === "PASS") {
        if (awarded > 0) {
          coinMsg = `${t("congrats_added")} <b>${awarded}</b> ${t("coins")}.`;
        } else {
          coinMsg = `${t("passed_no_extra_coins")} <b>${prev}</b> ${t("coins_or_more")}.`;
        }
      } else {
        coinMsg = `${t("coins_only_on_pass")}`;
      }

      el("resMeta").innerHTML = `
        <div style="margin-bottom:10px">${coinMsg}</div>
        <span class="pill">${t("score")}: <b>${j.score}</b></span>
        <span class="pill">${t("decision")}: <b class="${cls}">${decision}</b></span>
        <span class="pill">${t("coins_added_now")}: <b>${awarded}</b></span>
        <span class="pill">${t("eligible_this_submit")}: <b>${total}</b></span>
        <span class="pill">${t("prev_best")}: <b>${prev}</b></span>
        <span class="pill">${t("best_now")}: <b>${bestNow}</b></span>
        <span class="pill">${t("submission_id")}: <b>${j.submission_id}</b></span>
      `;
      el("resFeedback").textContent = j.feedback || "";
      const fixes = Array.isArray(j.fixes) ? j.fixes : [];
      el("resFixes").innerHTML = fixes.length
        ? "<h4>" + t("suggested_fixes") + "</h4><ul>" + fixes.map(x=>`<li>${esc(x)}</li>`).join("") + "</ul>"
        : "";
    } finally {
      el("submitBtn").disabled = false;
      el("submitBtn").textContent = t("submit_project_for_review");
    }
  }

  el("submitBtn").addEventListener("click", submitProject);

  (async ()=>{
    await loadPhase3Cta();
    await loadProject();
    await loadLastSubmission();
  })();
</script>
<script>
document.getElementById("logoutBtn")?.addEventListener("click", async function(e){
  e.preventDefault();

  try {
    await fetch("/utbn-backend/api/logout.php", {
      method: "POST",
      credentials: "include",
      headers: {
        "X-CSRF-Token": localStorage.getItem("csrf_token") || ""
      }
    });
  } catch (err) {}

  localStorage.removeItem("csrf_token");
  window.location.href = "login.html";
});
</script>
</body>
</html>