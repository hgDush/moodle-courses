#!/usr/bin/env python3
"""Build the 12 Module 3 H5P elements (11 types) from the package material.

Usage: build_h5p.py <h5plibs.json> <assets_dir> <etextbook.md> <slides.md> <out_dir>

Every element names its source (slide / question / eTextbook section) in ELEMENTS below; the
deploy script copies that list into the activity description. Feedback texts from the question
bank are copied word for word (an encouraging word may be put in front of it).
"""
import html
import json
import re
import subprocess
import sys

from h5p_lib import Lib, Builder, text, p

LIBS, ASSETS, ETB, SLIDES, OUT = sys.argv[1:6]
lib = Lib(LIBS)

# ------------------------------------------------------------------ question bank items used in H5P
QB = {
    1: ("Scanning paper archives into PDF files is the same as digital transformation.", "false",
        "Scanning is digitisation: information is converted into digital form. Digital transformation changes how an organisation works and delivers its services."),
    2: ("Global Internet governance is managed by a single UN agency.", "false",
        "Many actors are involved: states, the ITU, the Internet Governance Forum, technical bodies, companies and civil society. This is called the multistakeholder model."),
    3: ("Globally, fewer women than men use the Internet.", "true",
        "ITU data show a persistent gender gap in Internet use, larger in low-income countries. This is one dimension of the gender digital divide."),
    4: ("Which example best describes digitalisation?",
        ["Scanning paper visa forms into PDF files",
         "*Replacing counter queues with an online visa application that is processed digitally",
         "Buying new computers for an embassy", "Printing an e-mail to archive it"],
        "Digitalisation uses digital technology to change a process. Scanning is only digitisation; buying hardware alone changes no process."),
    5: ("What does the \"once-only\" principle mean?",
        ["Each public service can be used only once per year",
         "*Citizens and businesses provide the same information to public administrations only once",
         "Each ministry may have only one website", "A digital signature can be used only once"],
        "Under the once-only principle, administrations re-use data they already hold (with safeguards) instead of asking people for it again."),
    6: ("What is Estonia's X-Road?",
        ["A national social network for citizens",
         "*A data-exchange layer that lets public and private information systems exchange data securely",
         "A motorway toll system", "The national cybersecurity agency"],
        "X-Road is a classic example of digital public infrastructure: it connects databases so services can share data securely."),
    7: ("Which process created the Internet Governance Forum (IGF)?",
        ["The Treaty of Lisbon", "*The World Summit on the Information Society (Tunis Agenda, 2005)",
         "The G7 summit", "The Paris Agreement"],
        "The IGF was established by the WSIS Tunis Agenda (2005) as a multistakeholder forum convened by the UN Secretary-General."),
}


def tf(question, correct, feedback, encourage=True, title=""):
    return {"library": "H5P.TrueFalse", "title": title or question[:60], "params": {
        "question": p(html.escape(question)), "correct": correct,
        "behaviour": {"enableRetry": True, "enableSolutionsButton": True,
                      "feedbackOnCorrect": ("Well done! " if encourage else "") + feedback,
                      "feedbackOnWrong": ("Good try. " if encourage else "") + feedback}}}


def tf_qb(n, encourage=True):
    q, c, fb = QB[n]
    return tf(q, c, fb, encourage, title=f"Q{n}")


def mc(question, options, feedback, title=""):
    """options: list of strings, the correct one starts with '*'. Feedback shown for every answer."""
    answers = []
    for o in options:
        ok = o.startswith("*")
        answers.append({"text": f"<div>{html.escape(o.lstrip('*'))}</div>", "correct": ok,
                        "tipsAndFeedback": {"chosenFeedback": f"<div>{html.escape(feedback)}</div>"}})
    return {"library": "H5P.MultiChoice", "title": title or question[:60], "params": {
        "question": p(html.escape(question)), "answers": answers,
        "overallFeedback": [{"from": 0, "to": 100, "feedback": feedback}],
        "behaviour": {"enableRetry": True, "enableSolutionsButton": True, "type": "single", "singlePoint": True,
                      "randomAnswers": True}}}


def mc_qb(n):
    q, opts, fb = QB[n]
    return mc(q, opts, fb, title=f"Q{n}")


def image(b, path, alt, title=""):
    return {"library": "H5P.Image", "title": title or alt[:60],
            "params": {"file": b.image(path), "alt": alt, "decorative": False}}


ELEMENTS = []   # (file, title, section, source, gender-lens?, graded?)


MINUTES = {"01": 8, "02": 8, "03": 6, "04": 6, "05": 25, "06": 4, "07": 5, "08": 6, "09": 4, "10": 8, "11": 45, "12": 10}
OPTIONAL = {"11"}   # pilot fix 3: the eTextbook is deepening material, not required for completion


def build(fname, machine, params, title, section, source, gender=False, graded=True, builder=None):
    b = builder or Builder(lib)
    b.package(machine, params, title, f"{OUT}/{fname}")
    ELEMENTS.append({"file": fname, "title": title, "section": section, "source": source,
                     "gender": gender, "graded": graded, "type": machine,
                     "minutes": MINUTES[fname[:2]], "optional": fname[:2] in OPTIONAL})
    print(f"  built {fname:34s} {machine}")


# ================================================================== 1. ENGAGE - Column (replaces the intro video)
b = Builder(lib)
build("01-engage-column.h5p", "H5P.Column", {"content": [
    {"content": text("<h2>Engage: What is digital governance?</h2>"
                     "<p><strong>Opening question:</strong> Which public service did you last use online, and who made it possible?</p>"
                     "<p>Think about it for a minute and share your answer in the forum below. Then try the three warm-up questions. "
                     "They are <em>not graded</em> - just see what you already know.</p>", "Opening question")},
    {"content": image(b, f"{ASSETS}/slides/s-01.png",
                      "Module 3 title slide: Digital Transformation and Global Governance - who changes the state, who governs the digital world, and who is left out",
                      "Title slide")},
    {"content": tf_qb(1)}, {"content": tf_qb(2)}, {"content": tf_qb(3)},
]}, "Engage: What is digital governance? (warm-up)", "2. Engage",
    "MPT section 11 Engage; question bank set A (Q1-Q3); slide 1. Replaces the Interactive Video of the intro video, which is not part of this build.",
    gender=True, graded=False, builder=b)

# ================================================================== 2. EXPLORE - Dialog Cards (8 concepts)
cards = [
    ("Digitisation", "Converting information from analogue to digital form. Example: scanning paper visa forms into PDF files.", "slide 6"),
    ("Digitalisation", "Using digital technology to change a process. Example: an online visa application that is processed digitally.", "slide 6"),
    ("Digital transformation", "Organisation-wide change of services, structures and culture, built around data and users. Example: a ministry redesigns all consular services as one user-centred digital platform.", "slide 6"),
    ("Once-only principle", "Citizens and businesses provide the same information to public administrations only once; administrations re-use data they already hold (with safeguards).", "slide 8, Q5"),
    ("Interoperability", "Systems of different institutions exchange data securely. Example: Estonia's X-Road data-exchange layer.", "slide 9"),
    ("Digital public infrastructure (DPI)", "Shared building blocks that many services can use, like roads for the digital state: digital identity, secure data exchange and digital payments.", "slide 9, eTextbook 1.2.2"),
    ("Multistakeholder model", "Governments, the private sector, civil society and the technical community shape policy together. Example: the Internet Governance Forum (IGF).", "slide 10"),
    ("EGDI", "UN E-Government Development Index: three equally weighted indices - Online Services (OSI), Telecommunications Infrastructure (TII) and Human Capital (HCI). Score from 0 to 1.", "slide 15"),
]
build("02-explore-dialogcards.h5p", "H5P.Dialogcards", {
    "title": "<p>Key concepts of Module 3</p>",
    "description": "<p>Read the concept, think of an explanation, then turn the card.</p>",
    "dialogs": [{"text": f"<p style=\"text-align:center\"><strong>{html.escape(c)}</strong></p>",
                 "answer": f"<p style=\"text-align:center\">{html.escape(a)}</p>"} for c, a, _ in cards],
    "behaviour": {"enableRetry": True, "randomCards": False, "scaleTextNotCard": True},
}, "Explore: 8 concept cards", "3. Explore",
    "Slides 6, 8, 9, 10, 15; C6 eTextbook 1.2.2; question Q5", graded=False)


# ================================================================== 3./8. Drag and Drop helpers
def dragdrop(fname, title, section, source, bg, size, intro, items, zones, item_w, item_h, top, cols, gender=False):
    """items: (label, zone index); zones: (label, x, y, w, h, feedback) in px of the canvas."""
    b = Builder(lib)
    W, H = size
    em = 16.0
    elements, zonesout = [], []
    for i, (label, _) in enumerate(items):
        r, c = divmod(i, cols)
        x = 6 + c * (item_w + 6)
        y = top + r * (item_h + 10)
        elements.append({
            "type": {"library": "H5P.AdvancedText", "params": {"text": f"<p>{html.escape(label)}</p>"}, "title": label[:60]},
            "x": round(x / W * 100, 3), "y": round(y / H * 100, 3),
            "width": round(item_w / em, 3), "height": round(item_h / em, 3),
            "dropZones": [str(z) for z in range(len(zones))], "backgroundOpacity": 100, "multiple": False})
    for zi, (label, x, y, w, h, fb, *tip) in enumerate(zones):
        zonesout.append({
            "label": f"<div>{html.escape(label)}</div>", "showLabel": True,
            "x": round(x / W * 100, 3), "y": round(y / H * 100, 3),
            "width": round(w / em, 3), "height": round(h / em, 3),
            "correctElements": [str(i) for i, (_, z) in enumerate(items) if z == zi],
            "backgroundOpacity": 0, "single": False, "autoAlign": True,
            "tipsAndFeedback": {"feedbackOnCorrect": fb, "feedbackOnIncorrect": fb, **({"tip": tip[0]} if tip else {})}})
    build(fname, "H5P.DragQuestion", {
        "question": {"settings": {"background": b.image(bg), "size": {"width": W, "height": H}},
                     "task": {"elements": elements, "dropZones": zonesout}},
        "overallFeedback": [{"from": 0, "to": 100, "feedback": intro}],
        "behaviour": {"enableRetry": True, "enableCheckButton": True, "singlePoint": False, "applyPenalties": False,
                      "showTitle": True, "enableFullScreen": True},
    }, title, section, source, gender=gender, builder=b)


# 3. EXPLORE - consular services into the three levels of change (slide 6, Q4, Q14)
dragdrop("03-explore-dragdrop-levels.h5p", "Explore: Three levels of change in consular services", "3. Explore",
         "Slide 6 (three levels, consular examples); questions Q1, Q4, Q14; eTextbook 1.2.1",
         f"{ASSETS}/dnd-levels.png", (600, 650),
         "Digitisation converts information to digital form; digitalisation changes a process with digital technology; digital transformation changes services, structures and culture around data and users.",
         [("Scanning paper visa forms into PDF files", 0),
          ("Digitising the ministry's paper archives", 0),
          ("Online visa application processed digitally", 1),
          ("Consular appointments booked online with status tracking", 1),
          ("Visa fees paid by card in the online application", 1),
          ("Ministry redesigns all consular services as one user-centred platform", 2),
          ("Whole ministry reorganised around once-only data use", 2)],
         [("Digitisation", 6, 284, 192, 360, "Digitisation: converting information from analogue to digital form."),
          ("Digitalisation", 204, 284, 192, 360, "Digitalisation: using digital technology to change a process."),
          ("Digital transformation", 402, 284, 192, 360, "Digital transformation: organisation-wide change of services, structures and culture, built around data and users.",
           "Tip: if the whole organisation changes how it works (services, structures, use of data), it is transformation - not one improved process.")],
         item_w=188, item_h=80, top=8, cols=3)

# ================================================================== 4. EXPLORE - Image Juxtaposition
b = Builder(lib)
build("04-explore-juxtaposition.h5p", "H5P.ImageJuxtaposition", {
    "taskDescription": "<p><strong>What is different?</strong> Move the slider to compare the state portals of Estonia (eesti.ee) and Kosovo (eKosova). "
                       "Look at languages, login and digital identity, how services are organised, and who might find the portal hard to use. "
                       "Note your answer for the Elaborate task.</p>",
    "imageBefore": {"imageBefore": {"library": "H5P.Image", "title": "eesti.ee", "params": {
        "file": b.image(f"{ASSETS}/portal-estonia.png"), "alt": "Start page of the Estonian state portal eesti.ee: Home of digital services, search field, popular searches and topics for individuals; screenshot 15.12.2026"}},
        "labelBefore": "Estonia - eesti.ee"},
    "imageAfter": {"imageAfter": {"library": "H5P.Image", "title": "eKosova", "params": {
        "file": b.image(f"{ASSETS}/portal-kosovo.png"), "alt": "Start page of the Kosovo state portal eKosova (in Albanian): platform of online services, service search, login and registration buttons; screenshot 15.12.2026"}},
        "labelAfter": "Kosovo - eKosova"},
    "behavior": {"startingPosition": 50, "sliderOrientation": "horizontal"},
}, "Explore: Two e-government portals - Estonia and Kosovo", "3. Explore",
    "MPT Explore phase (compare two e-government portals); own dated screenshots of eesti.ee and ekosova.rks-gov.net (15.12.2026); eTextbook 1.3",
    graded=False, builder=b)

# ================================================================== 5. EXPLAIN - Course Presentation (24 slides)
slides_text = {}
for blk in re.split(r"\n## Slide (\d+)\n", "\n" + open(SLIDES, encoding="utf-8").read())[1:]:
    pass
parts = re.split(r"\n## Slide (\d+)\n", open(SLIDES, encoding="utf-8").read())
for i in range(1, len(parts), 2):
    n = int(parts[i])
    lines = [l[2:].strip() for l in parts[i + 1].splitlines() if l.startswith("- ")]
    lines = [l for l in lines if not re.fullmatch(r"\d+|[+=]|0\d", l)]
    slides_text[n] = " / ".join(lines)
b = Builder(lib)
questions_on = {
    6: mc_qb(4),
    9: mc_qb(6),
    10: tf_qb(2, encourage=False),
    15: tf("The EGDI shows who actually uses digital government services.", "false",
           "Limits: the index shows capacity and supply, not who actually uses services. Combine it with disaggregated data (e.g. by gender or age) and with the EU eGovernment Benchmark where available.",
           encourage=False, title="EGDI limits"),
    16: tf_qb(3, encourage=False),
}
slides = []
for n in range(1, 25):
    alt = f"Slide {n}: {slides_text.get(n, '')}"[:1000]
    els = [{"x": 0, "y": 0, "width": 100, "height": 100,
            "action": image(b, f"{ASSETS}/slides/s-{n:02d}.png", alt, f"Slide {n}")}]
    if n in questions_on:
        els.append({"x": 84, "y": 80, "width": 14, "height": 16, "displayAsButton": True, "buttonLabel": "Check yourself",
                    "buttonSize": "big", "title": "Check yourself", "action": questions_on[n]})
    slides.append({"elements": els, "keywords": [{"main": slides_text.get(n, "").split(" / ")[0][:100]}]})
build("05-explain-coursepresentation.h5p", "H5P.CoursePresentation", {
    "presentation": {"slides": slides, "keywordListEnabled": True, "keywordListAlwaysShow": False},
    "override": {"activeSurface": False, "hideSummarySlide": False, "enablePrintButton": False},
}, "Explain: Interactive lecture (24 slides)", "4. Explain",
    "M3_DigitalTransformationGlobalGovernance_Slides.pptx (24 slides); questions on slide 6 (Q4), 9 (Q6), 10 (Q2), 15 (EGDI limits, slide text), 16 (Q3)",
    gender=True, builder=b)

# ================================================================== 6. EXPLAIN - Sort the Paragraphs (slide 11)
build("06-explain-sortparagraphs.h5p", "H5P.SortParagraphs", {
    "taskDescription": "<p>Put the five milestones of global digital governance in chronological order (oldest first).</p>"
                       "<p><em>Hint: the OECD guidance for governments came six years before the UN Secretary-General's Roadmap.</em></p>",
    "paragraphs": [
        "<p>World Summit on the Information Society (WSIS), Geneva and Tunis: the Tunis Agenda creates the IGF.</p>",
        "<p>First Internet Governance Forum: annual multistakeholder dialogue convened by the UN Secretary-General.</p>",
        "<p>OECD Recommendation on Digital Government Strategies: guidance for governments moving from e-government to digital government.</p>",
        "<p>UN Roadmap for Digital Cooperation: Secretary-General's agenda on connectivity, digital public goods, human rights, AI.</p>",
        "<p>UN Global Digital Compact: adopted with the Pact for the Future at the Summit of the Future.</p>"],
    "overallFeedback": [{"from": 0, "to": 100, "feedback": "Order: WSIS (2003-05) - first IGF (2006) - OECD Recommendation (2014) - UN Roadmap (2020) - Global Digital Compact (2024)."}],
    "behaviour": {"scoringMode": "transitions", "applyPenalties": False, "enableRetry": True, "enableSolutionsButton": True},
}, "Explain: Milestones of global digital governance", "4. Explain", "Slide 11 (milestones 2003-05, 2006, 2014, 2020, 2024); question Q7")

# ================================================================== 7. EXPLAIN - Drag and Drop actor map (slide 10)
dragdrop("07-explain-dragdrop-actors.h5p", "Explain: Who governs the digital domain? Actor map", "4. Explain",
         "Slide 10 (multistakeholder vs multilateral model); questions Q2, Q11",
         f"{ASSETS}/dnd-actors.png", (600, 512),
         "Most real arrangements mix the two models: the IGF and the technical bodies are multistakeholder; the ITU, UN General Assembly resolutions and the Global Digital Compact negotiated by member states are multilateral.",
         [("Internet Governance Forum (IGF)", 0),
          ("Technical bodies for Internet names and standards", 0),
          ("ITU", 1),
          ("UN General Assembly resolutions", 1),
          ("Global Digital Compact, negotiated by member states", 1)],
         [("Multistakeholder model", 6, 176, 291, 330, "Multistakeholder: governments, private sector, civil society and the technical community shape policy together."),
          ("Multilateral model", 303, 176, 291, 330, "Multilateral: states negotiate and decide, usually inside intergovernmental organisations.")],
         item_w=188, item_h=70, top=8, cols=3)

# ================================================================== 8. EXPLAIN - Image Hotspots (slide 15 + table 1.3)
b = Builder(lib)


def hs(x, y, header, body):
    return {"position": {"x": x, "y": y, "legacyPositioning": False}, "header": header, "alwaysFullscreen": False,
            "content": [{"library": "H5P.Text", "title": header, "params": {"text": body}}]}


src13 = "<p><em>Source: UN DESA (2024), United Nations E-Government Survey 2024, Technical Appendix, Table 2.4, p. 26 (C6 eTextbook, Table 1.3).</em></p>"
build("08-explain-imagehotspots-egdi.h5p", "H5P.ImageHotspots", {
    "image": b.image(f"{ASSETS}/slides/s-15.png"),
    "backgroundImageAltText": "Slide 15: Measuring digital government: the EGDI. OSI + TII + HCI = EGDI, score from 0 to 1, each component one third of the weight. Limits: the index shows capacity and supply, not who actually uses services.",
    "hotspots": [
        hs(21.5, 65, "OSI - Online Services Index",
           "<p>Scope and quality of online government services.</p><p><strong>2024:</strong> Estonia 0.9954 &middot; Albania 0.8144 (gap 0.1810)</p>" + src13),
        hs(44, 65, "TII - Telecommunications Infrastructure Index",
           "<p>Internet users, mobile and broadband subscriptions.</p><p><strong>2024:</strong> Estonia 0.9731 &middot; Albania 0.7750 (gap 0.1981 - the largest component gap)</p>" + src13),
        hs(66.5, 65, "HCI - Human Capital Index",
           "<p>Adult literacy, school enrolment and years of schooling.</p><p><strong>2024:</strong> Estonia 0.9497 &middot; Albania 0.8106 (gap 0.1391)</p>" + src13),
        hs(92, 65, "EGDI",
           "<p>EGDI = (OSI + TII + HCI) / 3, on a 0-1 scale.</p><p><strong>2024:</strong> Estonia 0.9727 (rank 2) &middot; Albania 0.8000 (rank 62). Denmark ranked first.</p>"
           "<p>Kosovo is outside the Survey's coverage of 193 UN Member States, so it has no official EGDI score.</p>" + src13),
        hs(42, 80.5, "Limits - who is left out?",
           "<p>The index shows capacity and supply, not who actually uses services. It does not establish how equally different groups - women and men, older people, rural residents - use services or how satisfied they are.</p>"
           "<p>Combine it with disaggregated data (e.g. by gender or age) and with the EU eGovernment Benchmark where available.</p>"),
    ],
}, "Explain: The EGDI and its limits", "4. Explain",
    "Slide 15 (EGDI components and limits); C6 eTextbook 1.2.4-1.2.5 and Table 1.3 (Estonia and Albania 2024)", gender=True, graded=False, builder=b)

# ================================================================== 9. EXPLAIN - Fill in the Blanks (slide 13, table 1.2)
build("09-explain-blanks-digitaldecade.h5p", "H5P.Blanks", {
    "text": "<p>Complete the EU Digital Decade 2030 targets (2030 Digital Compass; Decision (EU) 2022/2481, Article 4).</p>",
    "questions": [
        "<p><strong>Skills:</strong> at least *80%/80 %/80* of people aged 16-74 have basic digital skills.</p>",
        "<p><strong>Skills:</strong> at least *20 million/20,000,000/20 000 000/20000000* employed ICT specialists, with greater participation by *women*.</p>",
        "<p><strong>Digitalisation of public services:</strong> *100%/100 %/100* online accessibility of key public services.</p>"],
    "overallFeedback": [{"from": 0, "to": 100, "feedback": "Targets: 80% of people aged 16-74 with basic digital skills; 20 million ICT specialists with greater participation by women; 100% of key public services online (Decision (EU) 2022/2481, Art. 4)."}],
    "behaviour": {"enableRetry": True, "enableSolutionsButton": True, "caseSensitive": False, "autoCheck": False,
                  "acceptSpellingErrors": True},
}, "Explain: EU Digital Decade targets", "4. Explain",
    "Slide 13; C6 eTextbook Table 1.2 (Decision (EU) 2022/2481, Art. 4); question Q10", gender=True)

# ================================================================== 10. EXPLAIN - Question Set (checkpoint Q4-Q7)
build("10-explain-questionset-checkpoint.h5p", "H5P.QuestionSet", {
    "introPage": {"showIntroPage": True, "title": "Checkpoint", "introduction": "<p>Four questions on the concepts so far. Practice mode: you get feedback after every answer and can retry as often as you like.</p>",
                  "startButtonText": "Start checkpoint"},
    "progressType": "dots", "passPercentage": 50,
    "questions": [mc_qb(4), mc_qb(5), mc_qb(6), mc_qb(7)],
    "endGame": {"showResultPage": True, "showSolutionButton": True, "showRetryButton": True,
                "message": "Your result", "overallFeedback": [{"from": 0, "to": 100, "feedback": "Review the feedback, then continue with the eTextbook chapter."}]},
    "override": {"checkButton": True},
}, "Explain: Checkpoint (Q4-Q7)", "4. Explain", "Question bank set B (Q4-Q7): practice, feedback after every answer")

# ================================================================== 11. EXPLAIN - Interactive Book (eTextbook 1.2.1-1.4)
etb = open(ETB, encoding="utf-8").read()


def md_section(start_pat, end_pat):
    s = re.search(start_pat, etb).start()
    e = re.search(end_pat, etb[s + 10:]).start() + s + 10
    return etb[s:e]


def md_to_parts(md, b):
    """Split markdown into H5P parts: AdvancedText for prose, H5P.Table for tables, H5P.Image for the figure."""
    parts, buf = [], []

    def flush():
        if not "".join(buf).strip():
            buf.clear()
            return
        h = subprocess.run(["pandoc", "-f", "gfm", "-t", "html"], input="\n".join(buf), capture_output=True, text=True).stdout
        h = re.sub(r"<h[1-6][^>]*>", "<h3>", h)
        h = re.sub(r"</h[1-6]>", "</h3>", h)
        h = re.sub(r"<(/?)(span|div|blockquote|figure|figcaption)[^>]*>", "", h)
        h = re.sub(r' (id|class|style)="[^"]*"', "", h)
        parts.append({"content": text(h, "Text")})
        buf.clear()

    lines = md.splitlines()
    i = 0
    while i < len(lines):
        l = lines[i]
        if l.startswith("|"):
            flush()
            tbl = []
            while i < len(lines) and lines[i].startswith("|"):
                tbl.append(lines[i]); i += 1
            h = subprocess.run(["pandoc", "-f", "gfm", "-t", "html"], input="\n".join(tbl), capture_output=True, text=True).stdout
            h = re.sub(r' (id|class|style)="[^"]*"', "", h).replace("<table>", '<table class="h5p-table">')
            parts.append({"content": {"library": "H5P.Table", "title": "Table", "params": {"text": f'<figure class="table">{h}</figure>'}}})
            continue
        if l.startswith("<img"):
            flush()
            while not lines[i].rstrip().endswith("/>"):
                i += 1
            parts.append({"content": image(b, f"{ASSETS}/figure-1-1.png",
                                           "Figure 1.1: Governance rules (lawful use of data, oversight, participation) guide digital identity, secure data exchange and digital payments. "
                                           "These building blocks support public services designed around user needs, whose inclusion (gender and accessibility), rights (privacy and remedies) and footprint (energy and equipment) must be assessed.",
                                           "Figure 1.1")})
            i += 1
            continue
        buf.append(l)
        i += 1
    flush()
    return parts


b = Builder(lib)
chapters_def = [
    ("1.2.1 From digitisation to digital transformation", r"### \*1\.2\.1", r"### \*1\.2\.2",
     mc("A visa application is filled in online, routed automatically to the responsible officer and paid for by card. Which level of change is this?",
        ["Digitisation", "*Digitalisation", "Digital transformation"],
        "Digitalisation is the use of digital technologies to change an existing process: the visa application is filled in online, routed automatically to the responsible officer and paid for by card.",
        "Check 1.2.1")),
    ("1.2.2 Digital government and digital public infrastructure", r"### \*1\.2\.2", r"### \*1\.2\.3",
     mc("Which three building blocks of digital public infrastructure (DPI) are usually named?",
        ["*Digital identity, secure data exchange and digital payments", "Data, platforms and cloud", "Websites, mobile apps and e-mail"],
        "Three building blocks are usually named: digital identity, which lets a person prove who they are online; secure data exchange between institutions; and digital payments.",
        "Check 1.2.2")),
    ("1.2.3 Who governs the digital domain?", r"### \*1\.2\.3", r"### \*1\.2\.4",
     tf("The Global Digital Compact is legally binding for all UN member states.", "false",
        "The Compact is politically, not legally, binding. Its importance lies in the fact that all UN member states agreed on a common agenda, and that it explicitly mentions gender equality and the need to close the gender digital divide.",
        encourage=False, title="Check 1.2.3")),
    ("1.2.4 Inclusion, rights, sustainability and measurement", r"### \*1\.2\.4", r"\n1\.2\.5 Comparing",
     mc("According to the ITU (2023), how many more men than women were online in 2023?",
        ["About 24 million", "*About 244 million", "About 2.4 billion"],
        "According to the ITU (2023), about 70% of men in the world used the Internet in 2023, compared with 65% of women, which means 244 million more men than women were online.",
        "Check 1.2.4")),
    ("1.2.5 Comparing Estonia and Albania with the EGDI", r"\n1\.2\.5 Comparing", r"## \*\*1\.3",
     mc("In the 2024 EGDI comparison of Estonia and Albania, which component shows the largest gap?",
        ["Online Services Index (OSI)", "*Telecommunications Infrastructure Index (TII)", "Human Capital Index (HCI)"],
        "The largest component gap is in telecommunications infrastructure: 0.1981, compared with 0.1810 for online services and 0.1391 for human capital.",
        "Check 1.2.5")),
    ("1.3 Mini case study: Estonia's X-Road and lessons for Kosovo", r"## \*\*1\.3", r"## \*\*1\.4",
     mc("Which DPI building block does Estonia's X-Road provide?",
        ["Digital identity", "*Secure data exchange between institutions", "Digital payments"],
        "Institutions retain their own databases and exchange authorised requests through encrypted, signed and logged connections. This supports lawful reuse of data and the once-only principle.",
        "Check 1.3")),
    ("1.4 Discussion questions", r"## \*\*1\.4", r"\*\*1\.5 Practical",
     tf("The EGDI shows how equally women and men use digital public services.", "false",
        "The national composite is useful for comparison, but does not establish how equally different groups use services or how satisfied they are. Additional evidence is needed on actual use, accessibility and outcomes.",
        encourage=False, title="Check 1.4")),
]
chapters = []
for title, s, e, question in chapters_def:
    md = md_section(s, e)
    md = "\n".join(md.splitlines()[1:])                    # drop the heading line, the chapter title replaces it
    md = re.sub(r"^Source: .*$", lambda m: f"*{m.group(0)}*", md, flags=re.M)
    content = [{"content": text(f"<h2>{html.escape(title)}</h2>", title)}] + md_to_parts(md, b)
    content.append({"content": text("<h3>Check your understanding</h3>", "Check")})
    content.append({"content": question})
    chapters.append({"library": "H5P.Column", "title": title, "params": {"content": content}})
build("11-explain-interactivebook.h5p", "H5P.InteractiveBook", {
    "showCoverPage": True,
    "bookCover": {"coverDescription": "<p style=\"text-align:center\"><strong>C6 eTextbook - Digital Transformation and Global Governance</strong><br>"
                                      "Chapter draft v0.1 (01.10.2026). Authors: Selim Daku, Dukagjin Leka &amp; Refik Ramadani. Sections 1.2.1-1.4, one check question at the end of each section.</p>"},
    "chapters": chapters,
    "behaviour": {"defaultTableOfContents": True, "progressIndicators": True, "progressAuto": True, "displaySummary": True, "enableRetry": True},
}, "Explain: eTextbook chapter - Digital Transformation and Global Governance", "4. Explain",
    "M3_LectureText_eTextbook (C6 chapter), sections 1.2.1-1.4 with Tables 1.1-1.3 and Figure 1.1; one comprehension question per section",
    gender=True, builder=b)

# ================================================================== 12. ELABORATE - Branching Scenario
def node(lib_, params, nxt, title, show=True):
    return {"type": {"library": lib_, "params": params, "title": title}, "showContentTitle": show,
            "proceedButtonText": "Proceed", "nextContentId": nxt, "contentBehaviour": "useBehavioural", "feedback": {}}


def bq(question, alternatives, title):
    return node("H5P.BranchingQuestion", {"branchingQuestion": {"question": p(question), "alternatives": alternatives}}, -1, title)


def alt(textv, nxt, title="", subtitle="", score=None):
    a = {"text": textv, "nextContentId": nxt}
    if nxt == -1:
        a["feedback"] = {"title": title, "subtitle": subtitle, "endScreenScore": score}
    return a


bs_content = [
    # 0
    node("H5P.AdvancedText", {"text": "<h2>The ministry moves consular services to digital by default</h2>"
         "<p>You are an analyst at Kosovo's Ministry of Foreign Affairs and Diaspora. The cabinet wants consular services - appointments, certificates and e-visas for citizens abroad and the diaspora - to become <em>digital by default</em> next year.</p>"
         "<p>Your task: choose the measures. After each choice you see <strong>who could be left out</strong> and why.</p>"}, 1, "Scenario"),
    # 1
    bq("What do you propose first?", [
        alt("Digital only: an online form that needs a smartphone, an individual e-mail account and online card payment", 2),
        alt("Digital by default, with assisted channels: help desk at the consulate and phone support", 3),
        alt("First build shared infrastructure: digital identity and secure data exchange (X-Road style, once-only)", 4)],
        "Decision 1"),
    # 2
    node("H5P.AdvancedText", {"text": "<h2>Who is left out?</h2>"
         "<p>A digital-only service can exclude people without access or digital skills, often disproportionately women and older people (Q12).</p>"
         "<ul><li><strong>Access:</strong> about 70% of men and 65% of women used the Internet in 2023 - 244 million more men than women (ITU, 2023); the gap is larger in low-income countries.</li>"
         "<li><strong>Skills and use:</strong> requiring a smartphone, an individual e-mail account and an online payment can be affected by care responsibilities, control over devices, affordability or digital skills.</li>"
         "<li><strong>Diaspora:</strong> citizens abroad with weak connectivity or without a suitable payment card.</li></ul>"
         "<p>These are causes to investigate with local evidence, not assumptions about all women or all men.</p>"}, 5, "Who is left out?"),
    # 3
    node("H5P.AdvancedText", {"text": "<h2>Assisted channels keep the door open</h2>"
         "<p>Digital-by-default services need assisted channels and digital-skills measures, otherwise they can widen existing divides, including the gender digital divide (Q12).</p>"
         "<p>People who cannot independently use a digital channel still get the service.</p>"}, 6, "Assisted channels"),
    # 4
    node("H5P.AdvancedText", {"text": "<h2>Infrastructure first: the X-Road lesson</h2>"
         "<p>With X-Road, institutions keep their own databases and exchange authorised requests through encrypted, signed and logged connections - the once-only principle in practice.</p>"
         "<p>But in 2017 a vulnerability in ID-card chips led to the suspension of certificates for 760,000 cards. The case shows the need for incident response and alternative authentication.</p>"}, 7, "X-Road lesson"),
    # 5
    bq("The cabinet asks you to fix the digital-only plan. What do you add?", [
        alt("Assisted access at consulates, phone support and digital-skills measures", -1,
            "Better late than never", "You added assisted channels and skills measures after the risk became visible. Next time, check who could be excluded before launch.", 6),
        alt("Nothing - people will learn to use the portal", -1,
            "The divide widens", "Without assisted channels and skills measures, digital-by-default services can widen existing divides, including the gender digital divide.", 0)],
        "Decision 2a"),
    # 6
    bq("How will you know whether some groups are still excluded?", [
        alt("Compare completed applications and requests for assistance by sex and age, where lawful and proportionate", -1,
            "Evidence-based and inclusive", "You designed an inclusive service and you measure who uses it - with disaggregated data, collected lawfully and only as far as necessary.", 10),
        alt("Kosovo's portal offers many services, so the service works for everyone", -1,
            "Supply is not use", "A portal's service count alone does not show that services are equally accessible. Indicators like the EGDI show capacity and supply, not who actually uses services.", 5)],
        "Decision 2b"),
    # 7
    bq("Your identity system has an incident. What keeps the consular service available?", [
        alt("An alternative authentication route and assisted access at the consulates", -1,
            "Resilient and inclusive", "Continuity measures and assisted access keep the service available - also for people who cannot use the digital channel.", 10),
        alt("Close the service until the identity system is fixed", -1,
            "Citizens abroad are stuck", "Without alternative authentication, an incident locks everybody out. People who cannot use a digital channel need an effective way to obtain the service.", 3)],
        "Decision 2c"),
]
build("12-elaborate-branching.h5p", "H5P.BranchingScenario", {
    "branchingScenario": {
        "title": "<p>The ministry moves consular services to digital by default</p>",
        "startScreen": {"startScreenTitle": "<p>Digital by default - who is left out?</p>",
                        "startScreenSubtitle": "<p>You are the analyst. Choose the measures.</p>"},
        "endScreens": [{"endScreenTitle": "<p>Scenario finished</p>", "endScreenSubtitle": "<p>Try another path to see who else could be left out.</p>",
                        "contentId": -1, "endScreenScore": 0}],
        "content": bs_content,
        "scoringOptionGroup": {"scoringOption": "static-end-score", "includeInteractionsScores": False},
        "behaviour": {"enableBackwardsNavigation": True, "forceContentFinished": False},
        "l10n": {"startScreenButtonText": "Start the scenario", "endScreenButtonText": "Try another path"},
    },
}, "Elaborate: Digital by default - who is left out?", "5. Elaborate",
    "Slides 9, 14, 16; question Q12; X-Road case and lessons for Kosovo (eTextbook 1.3); eTextbook 1.2.4 (gender lens)",
    gender=True)

json.dump(ELEMENTS, open(f"{OUT}/elements.json", "w"), indent=1, ensure_ascii=False)
types = {e["type"] for e in ELEMENTS}
print(f"{len(ELEMENTS)} elements, {len(types)} types, gender lens in {sum(e['gender'] for e in ELEMENTS)}")
