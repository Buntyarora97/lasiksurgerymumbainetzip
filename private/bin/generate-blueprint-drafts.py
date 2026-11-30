#!/usr/bin/env python3
"""Build workbook-aligned SEO articles and FAQs from the supplied workbook."""

from __future__ import annotations

import re
import zipfile
import xml.etree.ElementTree as ET
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
WORKBOOK = ROOT / "attached_assets" / "LASIK_Surgery_Mumbai_SEO_Blueprint_1793789172339.xlsx"
OUTPUT = ROOT / "database" / "seed-blueprint-drafts.sql"
NS = {"x": "http://schemas.openxmlformats.org/spreadsheetml/2006/main"}

CLUSTER_COPY = {
    "Eligibility": (
        "Suitability is a conclusion from an eye examination, not a label that can be assigned from age, prescription or a web quiz alone. A clinician may review the glasses prescription over time, corneal shape and thickness, tear film, pupil and retinal health, general health, medicines, work and personal expectations. One result rarely answers every part of the question.",
        "When the assessment raises a concern, the useful outcome may be to pause, treat an eye-surface problem, repeat measurements, choose another option or recommend no procedure. That is not a failed consultation. It is a decision that the expected benefit does not yet justify the risks for that individual.",
        "Questions about age, changing power, a thin cornea, dry eye or a medical condition should be discussed together rather than treated as isolated pass-or-fail rules. The same finding can matter differently depending on the full scan, the planned correction and the person's health history.",
    ),
    "Procedure": (
        "A procedure guide can explain the usual sequence, but it cannot predict every person's sensations or the exact time spent at a clinic. The technique, equipment, measurements, staff instructions and response to treatment all matter. Ask the care team to describe the steps for the specific procedure being considered.",
        "Before treatment, the team should confirm the treatment plan, eye and prescription details, consent, medicines and follow-up instructions. During a procedure, staff should explain how to communicate and what sensations are expected. Afterward, written instructions should identify drops, protective measures, review arrangements and whom to contact.",
        "Do not use a description of another person's surgery as a substitute for your own consent discussion. If a step, instrument, recovery instruction or term is unclear, ask for it to be explained in plain language before deciding.",
    ),
    "Cost": (
        "A headline price is not a complete comparison. Written estimates can differ in what they include: evaluation, scans, surgeon fees, the procedure, medicines, follow-up visits, enhancement policies, taxes or financing charges. Ask for the total expected amount and a written list of exclusions before comparing providers.",
        "There is no price in this guide that should be treated as a current quote from the clinic. Fees, insurance rules and financing offers can change. Confirm the current amount directly with the provider and read the insurer's policy or finance agreement rather than relying on an advertisement or an old online figure.",
        "A lower quote is not automatically poor care, and a higher quote is not proof of better care. The useful comparison is whether the proposed plan is clinically suitable, who is responsible for care, what is included and how unexpected questions or complications are handled.",
    ),
    "Recovery": (
        "Recovery is not a fixed countdown. Comfort and vision can change at different rates, and the schedule depends on the procedure, eye surface, treatment plan and individual healing. Use the written instructions from the treating team instead of copying a timeline from a blog or another patient's experience.",
        "Follow-up is part of care, not an optional extra. Keep every scheduled review, use prescribed drops exactly as directed and ask before restarting activities, cosmetics, swimming, driving, contact sports or non-prescribed eye products. If instructions conflict, contact the treating clinic for clarification.",
        "Call the treating team promptly for a symptom that is severe, worsening, unusual for the instructions you received or accompanied by a sudden change in vision. Seek urgent eye care if you cannot reach the team and the symptom feels urgent. Do not try to diagnose a complication from a search result.",
    ),
    "Side effects": (
        "Every procedure discussion should cover both common temporary symptoms and less common serious complications, without promising that a risk is zero. The relevant risks depend on the procedure, measurements, eye health and the person's priorities. Ask which risks matter most in your own case and how they would be monitored.",
        "A screening test can reduce uncertainty but cannot guarantee a particular result. A clinician should explain what a test found, what it cannot rule out, whether another test is needed and what alternatives remain if the original plan is not recommended.",
        "Seek prompt clinical advice for sudden worsening, marked pain, increasing redness, discharge or a major change in vision. This list is not exhaustive; follow the emergency instructions supplied by the treating team and do not delay urgent care while reading online.",
    ),
    "Compare": (
        "There is no universally best procedure for every eye. Options can differ in how they treat the cornea or lens, what measurements are needed, the recovery pattern, possible side effects, reversibility and long-term follow-up. A comparison is useful only when it uses the same person's examination findings for each option.",
        "Ask the clinician to explain why one option is recommended, which alternatives were considered and what finding makes them more or less appropriate. If the answer is only a brand name or a promise, ask for the clinical reasoning and the limits of the evidence.",
        "A table or online ranking cannot replace measurement of the eye. Technology names can also be used differently by providers, so confirm the exact procedure, platform and availability in writing rather than assuming that similar labels mean identical treatment.",
    ),
    "Conditions": (
        "Blur, glare, changing prescription or eye strain can have more than one cause. Symptoms are useful clues, not a diagnosis. An examination may include refraction, corneal maps, tear-film assessment, eye-pressure or retinal checks, depending on the symptoms and history.",
        "Correcting a glasses prescription does not necessarily treat the underlying eye condition. The care plan may involve monitoring, treating the surface of the eye, using glasses or contact lenses, referring to a specialist or considering a procedure only after the condition is understood.",
        "Bring previous prescriptions, test reports, medicines and a description of when symptoms occur. Mention changes over time, family history and any sudden onset. Do not stop prescribed medicines or change contact-lens use without advice from the clinician who knows your case.",
    ),
    "Myths & audiences": (
        "Lifestyle and occupation can shape a discussion, but they do not determine candidacy by themselves. Screen work, sport, travel, public-facing work, exams and uniformed-service rules can affect timing or priorities. They do not replace an eye examination or guarantee that a particular procedure is suitable.",
        "Separate a documented rule from a personal story, marketing claim or online myth. Ask who made the claim, when it was last checked and whether it applies to the exact procedure and person being discussed. For recruitment, insurance or workplace policies, confirm the current written rule with the responsible organisation.",
        "A thoughtful decision includes the option to wait or continue with glasses and contact lenses. A consultation should leave room for questions and a second opinion. Be cautious of pressure, guaranteed results, claims that one technique is always best or advice that discourages you from reading the consent information.",
    ),
}

VARIATIONS = [
    "A good decision starts by separating what is known from what still needs measurement. Write down the question that brought you here, the outcome you hope for and the concern you most want answered. Then ask the clinician to connect each recommendation to a finding from your own examination.",
    "The most useful comparison is personal rather than promotional. Ask what the proposed plan is intended to change, what it cannot change, what could make the plan change and what the next step would be if treatment is not advised. Clear answers help you compare options without assuming that surgery is necessary.",
    "Keep the discussion practical: which tests support the recommendation, what alternatives remain, what follow-up is required and what symptoms require a call? A written answer is easier to revisit than a verbal promise, especially when several procedures or financing options are being discussed.",
    "People often arrive with a short online checklist and leave with a more nuanced decision. That is expected. Measurements can reveal details that a prescription, photograph or online calculator cannot show, and the recommendation may change when the whole health history is considered.",
]

QUESTION_PROMPTS = {
    "Eligibility": [
        "Which examination finding most affects my suitability, and can you show me the result?",
        "Should any eye-surface or general-health issue be addressed before this decision?",
        "What alternatives would you discuss if this procedure is not suitable?",
        "Would waiting for another measurement or prescription review change the recommendation?",
        "What result is realistic for my eyes, and what correction might I still need?",
    ],
    "Procedure": [
        "Which exact procedure and platform are you proposing, and why?",
        "What will I be asked to do before, during and after the procedure?",
        "Who will answer questions during the procedure and after I return home?",
        "What instructions should I follow about food, medicines, transport and eye drops?",
        "Which symptoms should prompt a same-day call or urgent review?",
    ],
    "Cost": [
        "Does this written amount include the evaluation, scans, medicines and follow-up?",
        "What is excluded, and could any additional charge arise later?",
        "Who should I contact to verify a current price or insurer decision?",
        "What are the total financing charges, conditions and cancellation terms?",
        "How do I compare the clinical plan as well as the price?",
    ],
    "Recovery": [
        "Which written instructions apply to my exact procedure and eyes?",
        "When should I attend each review, and whom do I contact if plans change?",
        "Which activities should I pause, and who confirms when I can resume them?",
        "Which symptoms are expected in my case and which need prompt attention?",
        "What should I do if I miss a dose or an appointment?",
    ],
    "Side effects": [
        "Which risks are most relevant to my measurements and health history?",
        "How would you monitor or treat a symptom if it occurred?",
        "Which test findings could make you recommend against the procedure?",
        "What alternatives avoid or reduce the concern being discussed?",
        "How do I reach the team if symptoms change after treatment?",
    ],
    "Compare": [
        "Which finding makes you prefer this option over the alternative?",
        "What does each option change, and what does it leave unchanged?",
        "Which recovery and follow-up differences matter in my situation?",
        "What is the evidence limit behind the technology or brand claim?",
        "Can I take the written recommendation away and consider a second opinion?",
    ],
    "Conditions": [
        "What could explain this symptom, and which tests help distinguish causes?",
        "Does correcting my prescription treat the underlying condition or only the blur?",
        "Should another eye specialist review any finding before a procedure is considered?",
        "What changes should make me seek care sooner?",
        "Which records or medicines should I bring to the appointment?",
    ],
    "Myths & audiences": [
        "Does my work, sport or schedule affect suitability, or only the timing?",
        "Can you show me the current written policy that applies to my situation?",
        "Which part of this claim is evidence and which part is a personal experience?",
        "What is the option if I decide to wait or not have surgery?",
        "Who will provide follow-up if I am travelling or return to work?",
    ],
}


def workbook_rows(book: zipfile.ZipFile, sheet_number: int) -> list[dict[str, str]]:
    strings = []
    if "xl/sharedStrings.xml" in book.namelist():
        root = ET.fromstring(book.read("xl/sharedStrings.xml"))
        strings = ["".join(node.text or "" for node in item.findall(".//x:t", NS)) for item in root.findall("x:si", NS)]
    root = ET.fromstring(book.read(f"xl/worksheets/sheet{sheet_number}.xml"))
    result = []
    for row in root.findall(".//x:sheetData/x:row", NS):
        record = {}
        for cell in row.findall("x:c", NS):
            column = re.match(r"[A-Z]+", cell.attrib["r"]).group()
            value = cell.find("x:v", NS)
            if cell.attrib.get("t") == "inlineStr":
                record[column] = "".join(n.text or "" for n in cell.findall(".//x:t", NS))
            elif cell.attrib.get("t") == "s" and value is not None:
                record[column] = strings[int(value.text)]
            else:
                record[column] = value.text if value is not None else ""
        result.append(record)
    return result


def sql(value: str | None) -> str:
    value = (value or "").replace("\\", "\\\\").replace("'", "''")
    return "'" + value + "'"


def word_count(text: str) -> int:
    return len(text.split())


def money_page_anchor(path: str) -> str:
    names = {
        "/am-i-eligible-for-lasik/": "LASIK eligibility and suitability",
        "/pre-lasik-evaluation/": "the pre-LASIK evaluation",
        "/lasik-eye-surgery/": "the LASIK procedure guide",
        "/lasik-surgery-cost-mumbai/": "the LASIK cost guide",
        "/lasik-cost-calculator/": "the cost calculator",
        "/lasik-emi-insurance/": "the insurance and payment guide",
        "/lasik-recovery-aftercare/": "the recovery and aftercare guide",
        "/lasik-side-effects-risks/": "the LASIK risks guide",
        "/lasik-types/": "the procedure comparison guide",
        "/conditions/astigmatism/": "the astigmatism guide",
        "/conditions/myopia/": "the myopia guide",
        "/conditions/thin-cornea/": "the thin-cornea guide",
        "/dry-eye-treatment/": "the dry-eye guide",
        "/presbyopia-treatment/": "the presbyopia options guide",
        "/refractive-lens-exchange/": "the lens-exchange guide",
        "/keratoconus-c3r-treatment/": "the keratoconus guide",
        "/book-appointment/": "the evaluation booking page",
        "/dr-rohit-modi/": "the retina specialist profile",
        "/dr-shraddha-sureka-modi/": "the refractive surgeon profile",
        "/icl-surgery/": "the ICL procedure guide",
        "/smile-eye-surgery/": "the SMILE procedure guide",
        "/femto-lasik/": "the Femto LASIK guide",
        "/contoura-vision-cost-mumbai/": "the Contoura cost guide",
    }
    normalized = "/" + path.strip("/") + "/"
    return names.get(normalized, "the related LASIK patient guide")


def cluster_for(name: str) -> str:
    return name if name in CLUSTER_COPY else "Myths & audiences"


def faq_block(title: str, primary: str, cluster: str, related: list[str]) -> list[str]:
    category = cluster_for(cluster)
    prompts = QUESTION_PROMPTS[category]
    related_phrase = related[0] if related else primary
    return [
        f"Q: What should I know first about {title.rstrip('?')}?\nA: Start with the specific question you want answered and the measurements or policy that apply to you. This guide offers general information, but an individual recommendation requires the relevant clinical examination or current written policy.",
        f"Q: Can an online search for {primary} confirm what is right for me?\nA: No. Search results can explain terms and prepare questions, but they cannot examine the eye, confirm a diagnosis, verify current clinic availability or replace a written assessment from the responsible professional.",
        f"Q: Which detail about {related_phrase} should I bring to an appointment?\nA: Bring the exact prescription, report, policy wording or offer you are asking about, along with relevant medicines and history. Ask the clinician to explain what the information does and does not establish in your case.",
        f"Q: What if the first option discussed is not suitable?\nA: Ask why it is not recommended, whether the issue can be clarified or treated, and which alternatives—including waiting or continuing with glasses—are reasonable. Do not assume another procedure is automatically appropriate.",
    ]


def english_body(row: dict[str, str], index: int) -> str:
    title, excerpt = row["C"].strip(), row["H"].strip()
    primary = row["J"].strip()
    related = [term.strip() for term in row["K"].split(",") if term.strip()]
    cluster = cluster_for(row["B"].strip())
    link = row["O"].strip()
    anchor = money_page_anchor(link)
    quick, nuance, limits = CLUSTER_COPY[cluster]
    variant = VARIATIONS[index % len(VARIATIONS)]
    related_text = ", ".join(related[:3]) if related else primary
    focus, boundary, next_step = ARTICLE_ANGLES[row["A"]]
    sections = [
        f"People searching for “{primary}” usually want a clear answer before they book or compare options. "
        f"This guide explains the decision raised by “{title.rstrip('?')}” in plain language and links to {f'[{anchor}]({link.rstrip('/')})'} for the next step. "
        "It is general education, not a diagnosis, quote or treatment recommendation.",
        f"## The short answer\n{quick} For this topic, the practical question is not only “can it be done?” but also “what finding supports the plan, what are the alternatives, and what uncertainty remains?” A careful answer should name the evidence and its limits rather than promise a result.",
        f"## The point that changes this decision\n{focus} The useful next step is to connect this issue to the person's own records and examination, not to infer an answer from a headline or a general rule. Ask which finding matters most and how it changes the recommendation.",
        f"## What this information does not establish\n{boundary} A general explanation can help someone understand the question, but it cannot confirm an individual result, provider availability, policy or outcome. If a claim depends on a number, device, timeline or rule, ask for the source and date.",
        f"## What an assessment can clarify\n{nuance} Depending on the question, the clinician may review refraction, prior prescriptions, corneal maps and thickness, tear film, pupil measurements, eye pressure, retinal health or general medical history. Not every test is required for every person. Ask what each recommended test measures, what an unusual result could mean and whether repeat measurements are needed.",
        f"## How to interpret the information\n{limits} A measurement is one part of a decision, not a guarantee. Ask the clinician to connect the finding to the proposed option and explain whether it changes suitability, timing, follow-up or risk. If the answer uses a brand name or a broad label, ask what exact procedure, device or policy is meant and whether it is currently available.",
        f"## A useful next step for this topic\n{next_step} Write down the answer and any remaining uncertainty. If the plan depends on a report, quote, insurer response or external rule, ask for the current written document and verify it with the organisation responsible for it.",
        f"## A hypothetical example\nImagine someone whose main concern is {focus[0].lower() + focus[1:]}. Rather than treating that concern as an automatic yes or no, they can bring the relevant record, ask what it shows and compare the clinician's explanation with the limits described here. The next decision may be another test, a different option, waiting or no procedure. This is an illustration, not a patient story or a prediction of anyone's result.",
        f"## Trade-offs to compare\n{variant} For {title.rstrip('?')}, compare more than one dimension: what the option changes, what it cannot change, how recovery is managed, which follow-up is required and what alternatives remain. A person who values a particular activity or schedule should say so, but lifestyle preferences do not replace clinical findings.",
        f"## Prepare before you decide\nBring the latest and older prescriptions, relevant test reports, a list of medicines and a short note about symptoms or priorities. If you are comparing a price, insurer response or recruitment rule, bring the exact written document and date. Ask for the recommendation, inclusions, exclusions and follow-up plan in writing. Take time to read consent material and request an explanation of any term you do not understand.",
        f"## A practical decision checklist\nFirst, state the question in one sentence. Second, ask which measurement, history item or written rule answers it. Third, ask what remains uncertain. Fourth, compare the recommended option with reasonable alternatives, including waiting or continuing current correction. Fifth, confirm who is responsible for the next review and how to contact them if something changes. This process makes {primary} a useful starting point without turning a keyword into a diagnosis.",
        f"## Limits, safety and when to seek help\n{cluster_copy_safety(cluster)} Do not start, stop or change prescribed medicines based only on this article. For a new or worsening symptom, contact a qualified eye-care professional; sudden loss or major change in vision, severe pain or rapidly worsening symptoms deserve urgent assessment. Follow the clinic's written emergency instructions.",
        "## Questions to take to the consultation\n" + "\n\n".join(f"Ask: {question} The answer should refer to your own findings or the current written terms, not only to a general advertisement." for question in QUESTION_PROMPTS[cluster][:5]) + f"\n\nFor this article, also ask: {next_step}",
        "## Frequently asked questions\n\n" + "\n\n".join(faq_block(title, primary, cluster, related)),
        f"## Bottom line\n{title.rstrip('?')} is best approached as a question for a measured, individual discussion. Use the primary phrase “{primary}” and related questions such as {related_text} to organise your research, then verify the recommendation, alternatives, costs and follow-up directly. If you are ready to discuss your situation, start with {f'[{anchor}]({link.rstrip('/')})'} and bring your records. A decision to wait or not proceed can also be the appropriate outcome.",
    ]
    return "\n\n".join(sections)


def cluster_copy_safety(cluster: str) -> str:
    return {
        "Eligibility": "No checklist can guarantee candidacy. If a test suggests a concern, ask what it means and whether treatment, repeat testing, another option or no procedure is advised.",
        "Procedure": "Do not drive yourself unless the care team confirms it is safe, and do not alter medicines or drops without instructions. Exact preparation and recovery instructions vary by procedure and clinic.",
        "Cost": "This article is not a clinic quotation or insurance ruling. Verify the current written estimate and policy terms before making a payment or financial commitment.",
        "Recovery": "Do not use a general timeline to override your own instructions. If a symptom is severe, worsening or different from what the team described, contact the treating team promptly.",
        "Side effects": "Risk is never reduced to zero by a checklist. Ask how a concern would be monitored and what to do if symptoms change after treatment.",
        "Compare": "A comparison cannot establish that one technique is universally safer or better. The treating clinician should explain which evidence and measurements apply to your eyes.",
        "Conditions": "Symptoms alone do not identify the cause. Seek an examination when vision changes, and urgent care for sudden or severe changes.",
        "Myths & audiences": "Do not rely on a testimonial, social post or broad claim to make a medical decision. Verify policies with the organisation that issues them and treatment advice with a clinician.",
    }[cluster]


def article_decision_note(row: dict[str, str]) -> str:
    focus, boundary, next_step = ARTICLE_ANGLES[row["A"]]
    return (
        "## A three-part check before acting\n"
        "First, identify the exact claim, the date it was written and the source responsible for it. "
        "Second, match that claim to your own records and examination rather than assuming that a general example applies. "
        "Third, ask what result would change the recommendation and who should explain that result. "
        f"For this topic, remember that {focus[0].lower() + focus[1:]}. "
        f"Also keep in view that {boundary[0].lower() + boundary[1:]}. "
        f"A practical next step is to {next_step[0].lower() + next_step[1:]} "
        "Write down the answer, any remaining uncertainty and the follow-up contact. "
        "This process supports an informed discussion; it does not diagnose a condition or decide whether a procedure should be performed."
    )


def hindi_body(row: dict[str, str]) -> str:
    link = row["O"].strip()
    anchor = money_page_anchor(link)
    sections = [
        f"## चश्मा हटाने का ऑपरेशन: पहले सही सवाल समझें\n“Chashma hatane ka operation” यानी चश्मे पर निर्भरता कम करने की प्रक्रिया के बारे में लोग अक्सर LASIK, Femto LASIK, Contoura Vision, SMILE, PRK या ICL पूछते हैं। इन नामों का अर्थ एक जैसा नहीं है और हर विकल्प हर आंख के लिए उपयुक्त नहीं होता। यह लेख सामान्य जानकारी देता है, व्यक्तिगत निदान या इलाज की सलाह नहीं। अपनी जांच और विकल्पों पर बात करने के लिए {f'[{anchor}]({link.rstrip('/')})'} देखें।",
        "## आसान जवाब\nLASIK और दूसरे refractive procedures का उद्देश्य आंख की focusing power को बदलकर चश्मे या contact lens पर निर्भरता कम करना है। किस व्यक्ति को कौन-सा विकल्प सूट करेगा, यह केवल नंबर देखकर तय नहीं होता। आंख की जांच, cornea की बनावट, thickness, tear film, retina, स्वास्थ्य, दवाइयां और व्यक्ति की अपेक्षाएं साथ में देखी जाती हैं। कभी सही सलाह इलाज करना नहीं, बल्कि इंतजार करना, दूसरे विकल्प पर विचार करना या चश्मा जारी रखना भी हो सकती है।",
        "## अलग-अलग विकल्पों का अर्थ\nLASIK में cornea की सतह के नीचे laser से आकार बदलने की योजना बनती है। Femto LASIK में flap बनाने की तकनीक अलग हो सकती है। Contoura जैसे नाम topography-guided planning से जुड़े हो सकते हैं; exact platform और उपलब्धता clinic से पूछें। SMILE और PRK cornea पर अलग तरीके से काम करते हैं। ICL में आंख के भीतर corrective lens लगाया जाता है, जबकि lens exchange एक अलग प्रकार की surgery है। इन नामों से अकेले suitability, safety या परिणाम तय नहीं होते।",
        "## जांच में क्या देखा जा सकता है\nPre-operative evaluation में सही glasses power, पुराने prescription की तुलना, corneal topography या tomography, thickness, tear-film, pupil और आंख के स्वास्थ्य का मूल्यांकन शामिल हो सकता है। हर व्यक्ति को हर test की जरूरत नहीं होती। डॉक्टर से पूछें कि कौन-सी जांच क्यों की जा रही है, report में कौन-सा finding महत्वपूर्ण है और क्या repeat measurement आवश्यक है। अगर आप contact lens पहनते हैं, तो test से पहले उन्हें कितने समय रोकना है यह clinic की लिखित सलाह से तय करें।",
        "## कौन-सी बातें फैसला बदल सकती हैं\nबदलता हुआ नंबर, cornea की अनियमित बनावट, dry eye, keratoconus का संदेह, retina की समस्या, कुछ दवाइयां या general health की स्थिति निर्णय को प्रभावित कर सकती है। इसका अर्थ यह नहीं कि हर ऐसी स्थिति में surgery असंभव है; इसका अर्थ है कि जांच और सलाह व्यक्ति के हिसाब से चाहिए। Online quiz, दोस्त का अनुभव या advertisement आपकी आंखों की जांच नहीं कर सकता।",
        "## खर्च और लिखित estimate\nLASIK या चश्मा हटाने के ऑपरेशन का एक universal price नहीं होता। Technology, जांच, surgeon fee, medicines, follow-up, enhancement policy और taxes estimate में अलग-अलग शामिल हो सकते हैं। किसी पुराने article या offer को current clinic price न मानें। लिखित estimate में total amount, क्या शामिल है, क्या अलग से लगेगा, cancellation terms और financing charges पूछें। Insurance के नियम policy और insurer के अनुसार बदल सकते हैं; insurer से लिखित confirmation लें।",
        "## रिकवरी के बारे में क्या पूछें\nRecovery हर व्यक्ति और procedure में समान नहीं होती। आंखों की drops, protective measures, follow-up visits, काम, screen, driving, exercise, swimming और contact sports के लिए clinic की लिखित सलाह मानें। दूसरे व्यक्ति की timeline को अपनी timeline न मानें। अगर vision अचानक कम हो, तेज दर्द हो, redness बढ़े या कोई symptom तेजी से बिगड़े, तो treating team से तुरंत संपर्क करें; जरूरत महसूस हो तो urgent eye care लें।",
        "## अपॉइंटमेंट की तैयारी\nअपना latest और पुराने glasses prescription, test reports, medicines की सूची और पिछले eye treatments की जानकारी साथ रखें। अपने सवाल लिख लें: मुझे कौन-सा procedure क्यों सुझाया जा रहा है? दूसरे विकल्प क्या हैं? कौन-सी बात इस plan को बदल सकती है? follow-up कब होगा? अगर मुझे कोई परेशानी हो तो किस नंबर पर संपर्क करना है? समझ न आने वाले शब्द या consent form को समझाने के लिए समय मांगना बिल्कुल ठीक है।",
        "## फैसला लेने की छोटी सूची\nपहले अपना मुख्य सवाल साफ लिखें। फिर पूछें कि कौन-सी जांच या medical history उसका जवाब देगी। इसके बाद पूछें कि क्या अभी भी uncertainty है। LASIK, Contoura, SMILE, PRK या ICL को सिर्फ नाम या लोकप्रियता से compare न करें; अपने measurements, संभावित लाभ, सीमाएं, risks और follow-up के आधार पर चर्चा करें। अगर सलाह स्पष्ट न हो, लिखित recommendation लें और जरूरत हो तो दूसरा मत लें।",
        "## LASIK और दूसरे विकल्पों में फर्क\nLASIK, Femto LASIK, Contoura, SMILE और PRK cornea पर अलग-अलग तरीके से काम करते हैं। ICL में आंख के भीतर एक corrective lens लगाया जाता है, इसलिए उसकी जांच और follow-up भी अलग होते हैं। इन नामों को एक ही तकनीक या एक जैसी recovery न समझें। किसी brand या platform का नाम सुनकर यह न मानें कि वह हर clinic में उपलब्ध है या आपके लिए बेहतर है। डॉक्टर से पूछें कि आपकी जांच के आधार पर कौन-सा विकल्प विचार में है, वह क्या बदल सकता है और कौन-सी बात वह नहीं बदल सकता। अगर कोई विकल्प उचित न हो, तो चश्मा या contact lens जारी रखना भी चर्चा का हिस्सा हो सकता है।",
        "## जांच की report को कैसे समझें\nRefraction आपकी focusing power बताता है। Corneal topography या tomography cornea की सतह और shape के बारे में अलग जानकारी दे सकती है। Pachymetry कुछ स्थानों पर thickness मापती है, जबकि tear-film जांच आंख की सतह से जुड़ी समस्या समझने में मदद करती है। हर व्यक्ति को हर test की जरूरत नहीं होती। Report में एक number देखकर खुद suitability तय न करें। पूछें कि test की quality ठीक थी या नहीं, कौन-सा finding महत्वपूर्ण है और क्या दोबारा measurement चाहिए। पुराने prescriptions साथ रखने से बदलाव समझने में मदद मिल सकती है। Contact lens पहनते हैं तो test से पहले उन्हें रोकने की अवधि clinic से लिखित रूप में पूछें।",
        "## कब फैसला रोककर दोबारा पूछना चाहिए\nअगर prescription बदल रहा है, आंख में लगातार जलन है, cornea की report में कोई असामान्य बात है या retina और general health से जुड़ी चिंता है, तो अगला कदम जांच या specialist की राय हो सकता है। ऐसी किसी बात का मतलब अपने आप यह नहीं कि हर procedure हमेशा के लिए मना है। लेकिन online checklist या दोस्त का अनुभव कारण नहीं समझा सकता। पूछें कि चिंता क्या है, क्या उसे treat या clarify किया जा सकता है और कब दोबारा निर्णय लेना ठीक होगा। अचानक vision कम होना, तेज दर्द या तेजी से बढ़ती परेशानी हो तो routine appointment का इंतजार न करें; तुरंत medical help लें।",
        "## खर्च, insurance और EMI की पुष्टि\nकिसी पुराने article में दिखी कीमत को वर्तमान clinic estimate न मानें। Written estimate में पूछें कि जांच, surgeon fee, procedure, दवाइयां, follow-up, taxes और किसी बाद की जरूरत का खर्च शामिल है या नहीं। यह भी स्पष्ट करें कि राशि एक आंख के लिए है या दोनों के लिए। Insurance में coverage policy की wording, exclusions और insurer के decision पर निर्भर करती है; clinic की बात को approval न मानें। EMI लेते समय processing fee, interest, total repayment, payment dates और late charges पढ़ें। कोई भी financial document हस्ताक्षर करने से पहले समय लें और सवाल लिखित रूप में पूछें।",
        "## काम और recovery के लिए अपनी योजना बनाएं\nOffice screen, धूल वाली जगह, driving, makeup, swimming, gym, contact sports और बाहर की यात्रा के लिए एक ही timeline लागू नहीं होती। Surgery के बाद आराम ठीक लगने पर भी यह अपने आप clearance नहीं है। अपने actual काम और commute के बारे में clinic को बताएं। हर activity के लिए पूछें कि उसे कब शुरू करना है, कौन-सी precaution रखनी है और किस clinician से अनुमति लेनी है। Drops और protective shield के बारे में लिखित निर्देश मानें; अपनी ओर से medicine या schedule न बदलें। Follow-up visit की तारीख और emergency contact पहले से सेव करें, खासकर यदि आप Mumbai से बाहर रहते हैं।",
        "## Consent से पहले अंतिम पुष्टि\nकिस clinician ने आपकी जांच की और procedure कौन करेगा? कौन-सी report recommendation का मुख्य आधार है? दूसरे विकल्प क्यों नहीं चुने गए? संभावित लाभ के साथ कौन-सी सीमाएं और risks हैं? अगर surgery न कराएं या अभी इंतजार करें तो क्या विकल्प रहेगा? कुल खर्च और follow-up किस दस्तावेज में लिखा है? इन सवालों के जवाब समझने के बाद ही consent पढ़ें। किसी शब्द का अर्थ स्पष्ट न हो तो explanation मांगें। आप recommendation और reports की copy लेकर विचार करने का समय मांग सकते हैं। आवश्यकता हो तो स्वतंत्र second opinion लें; जल्दी निर्णय करने का दबाव स्वीकार करना जरूरी नहीं है।",
        "## डॉक्टर से पूछने योग्य बातें\nकौन-सी जांच मेरे लिए जरूरी है और उसका result क्या बताता है? क्या मेरा prescription स्थिर है? मेरी cornea और tear film के बारे में क्या निष्कर्ष है? सुझाया गया procedure कौन-सा है और क्यों? अगर यह विकल्प सही न हो तो क्या alternatives हैं? कुल खर्च में क्या शामिल है? follow-up और emergency contact की व्यवस्था क्या है? इन सवालों के जवाब अपनी रिपोर्ट और लिखित plan से जोड़कर समझें।",
        "## अक्सर पूछे जाने वाले सवाल",
        "Q: क्या online जानकारी से पता चल सकता है कि मैं LASIK करा सकता हूं?\nA: नहीं। Online जानकारी आपको सही सवाल तैयार करने में मदद करती है, लेकिन cornea, retina, tear film और prescription की जांच नहीं कर सकती। व्यक्तिगत सलाह के लिए आंखों की पूरी जांच जरूरी है।",
        "Q: क्या चश्मा हटाने का हर ऑपरेशन LASIK ही होता है?\nA: नहीं। LASIK, PRK, SMILE, ICL और lens procedures अलग-अलग तरीके हैं। कौन-सा विकल्प लागू है, यह जांच और clinician की सलाह पर निर्भर करता है।",
        "Q: क्या surgery से चश्मे की जरूरत हमेशा के लिए खत्म हो जाती है?\nA: किसी व्यक्ति के लिए lifetime result की गारंटी नहीं दी जा सकती। उम्र, प्राकृतिक lens changes और आंख की स्थिति भविष्य की vision को प्रभावित कर सकती है। अपनी अपेक्षा और संभावित सीमाएं पहले पूछें।",
        "Q: इलाज के बाद परेशानी हो तो क्या करें?\nA: अपने clinic की लिखित instructions और emergency contact का पालन करें। तेज दर्द, अचानक vision change या तेजी से बिगड़ते symptom पर तुरंत medical help लें।",
        "## अंतिम बात\nचश्मा हटाने का ऑपरेशन चुनते समय उद्देश्य सिर्फ चश्मे से छुटकारा पाना नहीं, बल्कि आंखों के लिए उचित और समझदारी भरा निर्णय लेना है। किसी भी technology का नाम परिणाम की गारंटी नहीं देता। जांच के निष्कर्ष, विकल्प, खर्च और follow-up को लिखित रूप में समझें।",
    ]
    return "\n\n".join(sections)


LEGACY_ADDITIONS = {
    "lasik-vs-icl-key-differences": (
        "LASIK and ICL answer different anatomical questions. LASIK reshapes corneal tissue; ICL places a lens inside the eye while leaving the corneal surface largely unchanged. That difference affects which measurements matter, the risks to discuss and the follow-up plan. Neither label alone says which is appropriate.",
        "For a LASIK discussion, ask how corneal maps, thickness, prescription and the planned treatment zone fit together. For an ICL discussion, ask which internal measurements and eye-health checks are needed, what lens is proposed and how the team will monitor the eye afterward. A high prescription does not automatically decide the choice.",
        "A useful comparison covers the intended correction, what tissue or structures are involved, the expected recovery, the possibility of residual prescription, potential side effects and the follow-up schedule. Ask the clinician to explain the trade-offs using your own reports, not a generic comparison table.",
        "Ask what happens if the first option is not recommended. Continuing with glasses or contact lenses may remain reasonable; another procedure should only be considered after its own suitability assessment. A second opinion can help when the recommendation, evidence or costs remain unclear.",
        "Q: Is ICL simply a type of LASIK?\nA: No. They use different approaches and have different assessments and follow-up. Ask the clinician to name the exact procedure and explain why it is being considered for your eyes.\n\nQ: Does a high prescription mean ICL is automatically better?\nA: No. Prescription is only one part of the decision. Corneal shape, eye measurements, health, expectations and the clinician's assessment also matter.\n\nQ: Which option is reversible?\nA: Do not treat a general description as a promise of easy reversal. Ask what removal or further treatment would involve, what risks remain and which structures could be affected.\n\nQ: Can this page choose for me?\nA: No. It can help you prepare questions; an individual recommendation requires an eye examination and a discussion of your goals.",
        "lasik vs icl, lasik and icl differences, implantable collamer lens",
    ),
    "how-lasik-eligibility-is-checked": (
        "An eligibility assessment begins with the reason for seeking treatment and the prescription history. The clinician may compare older and current prescriptions, ask about contact-lens wear and review symptoms, previous eye care, medicines and general health. If measurements are inconsistent, repeating them can be more useful than rushing to a decision.",
        "Corneal topography or tomography can show shape patterns; pachymetry measures thickness; tear-film assessment looks at the eye surface. Retinal or other eye-health checks may be considered based on the person's prescription and history. A single normal number cannot guarantee suitability, and an unusual result needs interpretation in context.",
        "The outcome may be to proceed with a discussion, collect more information, treat a surface problem, consider a different procedure, wait for stability or avoid elective surgery. Ask what finding led to that conclusion and whether a second measurement or specialist opinion would change anything.",
        "Bring old prescriptions, reports, medicines and a list of questions. Tell the clinician if you wear lenses, have changing vision, dry-eye symptoms, prior injuries or procedures, or a medical condition. Do not leave out a detail because it seems unrelated; it may help the clinician interpret a test.",
        "Q: Can an online eligibility quiz confirm I qualify?\nA: No. A quiz cannot measure the cornea, tear film or eye health. It may help you organise questions, but only a clinical assessment can evaluate suitability.\n\nQ: Does one test decide eligibility?\nA: Usually the recommendation uses several findings together. Ask what each test measures and how its result affects your options.\n\nQ: What if I am told I am not suitable?\nA: Ask why, whether the concern can be clarified, and which alternatives or no-treatment options are reasonable. Do not assume another procedure is automatically suitable.\n\nQ: Should I bring old prescriptions?\nA: Yes. They can help show how the prescription has changed. Bring reports and medicines too, and follow the clinic's instructions about contact lenses before testing.",
        "lasik eligibility assessment, lasik candidacy test, pre-lasik evaluation",
    ),
    "what-to-ask-during-lasik-consultation": (
        "Start by asking who will examine you, who will perform any procedure and who will provide follow-up. Confirm the clinician's relevant registration and training using official records, not only a website biography. Ask how the team handles a finding that makes the original plan unsuitable and who you can reach after you go home.",
        "Ask the clinician to explain your test results in plain language. Which findings support the recommendation? Which findings create uncertainty? What alternatives were considered? What can the proposed procedure change, and what will it not change? A clear answer should connect the recommendation to your own measurements.",
        "Discuss risks without being rushed. Ask which short-term symptoms may occur, which less common complications matter for your case, how they are monitored and what symptoms require urgent contact. Ask what follow-up visits are planned and what happens if you are travelling, miss an appointment or need another review.",
        "Request an itemised written estimate. Confirm what is included, what is excluded, whether medicines and follow-up cost extra, and what any enhancement or cancellation policy means. If financing or insurance is involved, read the insurer or lender's own written terms; a clinic discussion is not a guarantee of coverage.",
        "Take the consent form away if you need time. Ask for unfamiliar terms to be explained, discuss any medicine or health condition, and bring a support person if that helps you remember the answers. A consultation should allow you to consider waiting, continuing with glasses or seeking another opinion.",
        "Q: What is the most important consultation question?\nA: Ask why this procedure is recommended for your measurements, which alternatives were considered and what could change the plan. The answer should be specific to your examination.\n\nQ: Should I compare clinics by price alone?\nA: No. Compare the written plan, clinician responsibilities, tests, follow-up, inclusions and exclusions as well as cost.\n\nQ: Can I ask for a second opinion?\nA: Yes. You can request copies of your reports and take time to compare recommendations. Ask the clinic how to obtain your records.\n\nQ: Do I have to decide during the appointment?\nA: Ask for time to understand the risks, alternatives and consent information. Do not proceed if an important question remains unanswered.",
        "lasik consultation checklist, questions to ask lasik surgeon, lasik evaluation",
    ),
}

LEGACY_COMMON = [
    "Before a decision, ask the clinician to show how the recommendation follows from your own report. A useful explanation identifies the finding, explains why it matters, and states what information is still missing. If terms such as suitability, stability, residual correction or follow-up are used without explanation, ask for them in everyday language.",
    "Keep the discussion balanced. Ask about the expected benefit, the limitations, possible side effects, alternatives and the option of waiting. A responsible conversation does not promise a perfect outcome or imply that every person should choose surgery. The right choice can be different for two people with similar prescriptions because their eye measurements, health, work and expectations differ.",
    "Write down the recommendation and the next step before leaving. Confirm which tests have been completed, whether another visit is needed, who will contact you with results and whom to call if symptoms change. Keep copies of reports and the written estimate. These records make it easier to ask a second clinician to review the same information.",
    "Do not make a financial or medical decision from a headline, discount, testimonial or a single online answer. Verify current fees and policy terms in writing. For medical advice, speak with the professional responsible for your care. If you are unsure, take time to read the consent information and ask for an independent opinion.",
    "This guide cannot examine your eyes, confirm a diagnosis, promise an outcome or verify that a particular procedure is offered at a clinic. Treatment names, equipment and prices should be checked directly with the provider. Seek prompt professional help for a new or worsening vision problem, and follow the specific instructions given by your treating team.",
]
LEGACY_FINAL = [
    "## Final review checklist",
    "Before agreeing to a plan, make sure you can describe in your own words what the proposed procedure is intended to change, what it cannot change and why it is being considered for your measurements. Ask the clinician to identify the main finding behind the recommendation and any uncertainty that remains. If the plan depends on a test or policy, request a copy or a written explanation.",
    "Confirm the practical arrangements separately: the full written estimate, what is included, how follow-up is scheduled, which contact is appropriate for routine questions and which symptoms need urgent help. Check the date and source of any insurance, financing, workplace or recruitment rule; those terms can change and an old web page may not reflect the current policy.",
    "Take time to read the consent material. You may ask more questions, request your records, wait or seek another opinion. A good decision is one you understand, including the option not to proceed. If a new or worsening vision symptom develops, contact a qualified eye-care professional instead of relying on this article to diagnose its cause.",
]

LEGACY_LINKS = {
    "lasik-vs-icl-key-differences": ("/lasik-vs-icl", "the LASIK versus ICL comparison"),
    "how-lasik-eligibility-is-checked": ("/am-i-eligible-for-lasik", "the LASIK eligibility guide"),
    "what-to-ask-during-lasik-consultation": ("/book-appointment", "the evaluation booking page"),
}

FAQ_CONTEXT = {
    "Eligibility": "A clinician must interpret this alongside your prescription, corneal findings and overall eye health; an online response cannot confirm eligibility.",
    "Procedure": "Ask your care team which steps apply to the exact technique and what instructions you should follow before and after it.",
    "Cost": "Request a current written estimate and verify exclusions, follow-up charges and insurer or finance terms directly before committing.",
    "Recovery": "Use your own discharge instructions and contact the treating team if symptoms worsen or differ from the expected course.",
    "Side effects": "Ask the treating ophthalmologist how this risk relates to your eyes, how it is monitored and what symptoms need urgent attention.",
    "Compare": "Ask for a comparison using your own measurements and written treatment plan rather than a generic ranking or brand name.",
    "Conditions": "A symptom alone cannot confirm its cause; arrange an eye examination and bring prior prescriptions, reports and medicines.",
    "Myths & audiences": "Verify current workplace or recruitment rules with the organisation and ask a clinician to assess medical suitability individually.",
}

ARTICLE_ANGLES = {
    "B001": (
        "Candidacy is assembled from prescription history, corneal maps and thickness, tear-film condition, pupil and retinal findings, health history, medicines and the person's visual priorities.",
        "A birthday, one glasses number, online checklist or friend's result cannot show whether the treatment plan is suitable for this particular eye.",
        "Bring prescriptions from different dates and ask which finding supports, delays or rules out each option, including waiting or continuing with glasses.",
    ),
    "B002": (
        "Age matters alongside prescription stability, corneal measurements, near-vision changes and health. A minimum age does not make someone automatically ready for elective treatment.",
        "There is no single birthday that is the best age for everyone; people over 40 may also have age-related near-focus changes that LASIK does not stop.",
        "Ask how age affects the recommendation now, what could change with time and whether near-vision needs should be considered separately from distance correction.",
    ),
    "B003": (
        "Pachymetry records thickness at measured points, while shape maps describe other features. The clinician interprets both with planned tissue change and the whole cornea.",
        "A single thickness cutoff or a proposed residual-bed number cannot safely decide the case without measurement quality, map patterns and the treatment plan.",
        "Ask to see the map and the calculation used, what uncertainty remains and why any alternative is or is not appropriate for your eye.",
    ),
    "B004": (
        "Comparing dated prescriptions helps distinguish a stable refraction from a continuing change. Measurement method, contact-lens wear, age and eye health can affect interpretation.",
        "A commonly quoted stability period is not a guarantee, and a small change should not be judged without the actual records and examination.",
        "Bring previous prescriptions and ask what change the clinician sees, whether a repeat refraction is needed and what would make waiting safer.",
    ),
    "B005": (
        "After 40, near focus can change independently of distance prescription. A distance-correction procedure may not remove the future need for reading glasses.",
        "Monovision changes the visual task assigned to each eye and can affect depth perception or comfort; lens exchange has different intraocular risks.",
        "Discuss the reading and distance tasks you value, trial options where appropriate and future cataract planning before comparing procedures.",
    ),
    "B006": (
        "Diabetes can matter through current glucose control, retinal status, corneal surface, healing and medicines. The relevant findings vary between individuals.",
        "Having diabetes does not automatically approve or rule out LASIK, and one recent glucose value cannot represent the full eye-health assessment.",
        "Share current treatment and retinal records, ask whether any finding needs follow-up and clarify who will coordinate care if another specialist is involved.",
    ),
    "B007": (
        "Pregnancy and breastfeeding can coincide with changes in refraction or tear film; elective timing should account for stability, medicines and follow-up.",
        "A general calendar rule cannot replace an individual's medical history, breastfeeding status, eye measurements and advice from the treating clinicians.",
        "Ask which measurements should be stable before reconsidering treatment and what temporary vision-correction choices are suitable while waiting.",
    ),
    "B008": (
        "A reason not to proceed with LASIK may relate to the cornea, prescription, eye surface, retina, health or expectations; each concern needs its own explanation.",
        "PRK, SMILE, ICL, lens exchange and cross-linking are not interchangeable rescue choices, and none should be assumed suitable because LASIK is not.",
        "Request the specific finding, ask whether it can be clarified or treated, and compare alternatives only after their separate risks and tests are explained.",
    ),
    "B009": (
        "A surgery-day visit usually involves identity and eye checks, consent, preparation, the procedure and post-procedure instructions; the actual sequence varies by clinic.",
        "A minute-by-minute online script cannot promise a particular sensation, duration, device or same-day schedule for every patient.",
        "Confirm arrival instructions, transport, medicines, food guidance, companion needs and the written plan for the first review before the appointment.",
    ),
    "B010": (
        "People may notice pressure, light, wateriness or brief discomfort differently during and after a procedure; technique, anxiety and the eye surface all matter.",
        "No article can promise a painless experience or use another person's account as a prediction for an individual.",
        "Ask what sensations are expected for the proposed procedure, how to signal discomfort and which pain or vision changes need an urgent call.",
    ),
    "B011": (
        "Laser-on time is only one part of a visit. Checks, preparation, consent, waiting, recovery instructions and follow-up can take longer than the treatment step.",
        "A short procedure does not mean a short total visit, immediate driving clearance or a predictable appointment end time.",
        "Keep the day flexible, arrange transport as advised and ask the clinic how much time to reserve for your specific evaluation or procedure.",
    ),
    "B012": (
        "Refraction, corneal shape maps, thickness readings and tear-film checks answer different questions; a device name alone does not explain a result.",
        "Pentacam is one product name, not proof that a clinic uses that device, and no single scan can approve treatment by itself.",
        "Ask what each test measures, whether the scan quality is adequate and how the findings connect to the proposed plan or a decision to wait.",
    ),
    "B013": (
        "Contact lenses can temporarily influence corneal shape, and the effect depends on lens material, fit, wear pattern and the person's eye.",
        "There is no universal pause period that is safe to copy from an online article; measurements may need repeating if they are inconsistent.",
        "Tell the clinic exactly which lenses you wear and follow its written pause instructions before testing; do not stop prescribed care without advice.",
    ),
    "B014": (
        "Treating both eyes in one visit and staging separate visits are different care plans with different practical and clinical considerations.",
        "A common practice at one centre does not establish what is suitable for a particular person or prove that same-day treatment is required.",
        "Ask why the surgeon recommends one schedule, how follow-up and transport work, and what alternative plan would be used if the eyes respond differently.",
    ),
    "B015": (
        "A LASIK flap is a corneal layer created with a surgical instrument or laser, then repositioned. Healing and long-term precautions depend on the eye and activity.",
        "The phrase 'flap displacement' should not be used to imply that ordinary daily movement routinely shifts a healed flap or that flapless surgery is risk-free.",
        "Ask about the exact technique, healing instructions, trauma-related precautions and the trade-offs of PRK or another option for your sport or occupation.",
    ),
    "B016": (
        "A quote can differ by procedure, one-eye or two-eye billing, tests, surgeon fees, medicines, follow-up and what happens if additional care is needed.",
        "The title's broad market range is not a current Sentra price or a personalized estimate; no unverified amount should guide a purchase decision.",
        "Request a dated written estimate that separates included services, exclusions, taxes, review visits and any financing charge before comparing centres.",
    ),
    "B017": (
        "Insurance decisions depend on the exact policy wording, exclusions, indication, documentation and insurer review; employer coverage can have separate terms.",
        "A threshold or approval described for one plan is not a promise that another insurer will cover elective refractive surgery.",
        "Ask the insurer for a written pre-authorization decision, required records, limits and appeal route; verify any clinic statement with the policy owner.",
    ),
    "B018": (
        "A ten-year comparison depends on what a person actually spends on examinations, frames, lens changes, contact-lens products and replacements.",
        "A spreadsheet cannot promise a break-even year because future prices, prescription changes, maintenance, financing and surgical outcomes are uncertain.",
        "Use personal records and a written procedure quote, show assumptions clearly and compare continued correction as a valid option rather than a loss.",
    ),
    "B019": (
        "A headline offer may describe only one part of care; an estimate should identify tests, procedure, medicines, visits and possible later charges.",
        "A low price is not proof of poor care, just as a high price is not proof of quality or suitability.",
        "Ask for the full written amount, billing unit, exclusions, provider identity, cancellation terms and who handles concerns after treatment.",
    ),
    "B020": (
        "Topography-guided planning uses corneal-map information, but the map, treatment plan, available platform and individual's goals determine whether it is relevant.",
        "A technology label or higher fee cannot promise sharper vision or prove that the added cost benefits every patient.",
        "Ask what your map shows, what the proposed treatment changes compared with another option and whether the clinic has confirmed the exact platform and tariff.",
    ),
    "B021": (
        "An instalment plan can include processing fees, interest, taxes, down payments, missed-payment rules or a higher cash price despite 'no-cost' wording.",
        "A monthly figure alone hides total borrowing cost and does not confirm that a clinic, lender or offer is currently available.",
        "Request the lender's written schedule and total repayment, compare it with the cash quote and take time before signing or sharing financial documents.",
    ),
    "B022": (
        "Early comfort, fluctuating vision, drop use, protective measures and review timing vary with the procedure and individual healing.",
        "A day-by-day chart cannot define what is normal for every eye or replace the discharge instructions from the treating team.",
        "Keep the written plan nearby, attend each review and call promptly if a symptom is severe, worsening or different from what the clinician described.",
    ),
    "B023": (
        "Screen use can reduce blinking and make an already dry or tired eye feel worse; screen light itself does not explain every symptom.",
        "A universal screen ban or a fixed number of hours is not appropriate for every procedure or recovery plan.",
        "Follow the clinic's return-to-screen advice, take comfortable breaks, blink normally and ask whether persistent blur or discomfort needs an examination.",
    ),
    "B024": (
        "Desk work, dusty or windy sites, close-up tasks, driving, protective equipment and access to follow-up create different return-to-work questions.",
        "A coworker's return date or a promise of next-day readiness cannot determine safe timing for another person's eyes or job.",
        "Describe your actual duties and commute, ask for written restrictions and keep leave flexible until the treating clinician confirms the plan.",
    ),
    "B025": (
        "Walking, weights, inversions, sweat exposure and impact sports create different demands; the procedure and healing instructions matter.",
        "There is no single restart date for every exercise, and feeling comfortable does not necessarily mean the eye is ready for contact or water.",
        "Ask for activity-specific clearance, including what protective equipment is needed and what to do if sweat, dust or an impact reaches the eye.",
    ),
    "B026": (
        "Pools, natural water and hot tubs expose the eye to different contaminants; healing and protective measures affect when swimming can resume.",
        "A generic waiting period or ordinary goggles cannot replace the surgeon's clearance for a specific procedure and recovery.",
        "Ask separately about pool, sea and hot-tub use, and wait for written guidance before putting water or goggles near the eyes.",
    ),
    "B027": (
        "Cabin dryness may make an irritated eye feel less comfortable, while travel can complicate access to planned reviews or urgent care.",
        "A flight date alone cannot confirm readiness, and 'outstation' plans should not assume that follow-up can be skipped.",
        "Discuss the exact itinerary, return journey and nearest care option with the clinic before booking non-refundable travel around treatment.",
    ),
    "B028": (
        "Eye makeup, lash products, removers and skincare can involve particles, rubbing or contact near the healing eye.",
        "Product type and a person's procedure-specific instructions matter more than a universal number of makeup-free days.",
        "Ask when each product can resume, whether old eye cosmetics should be replaced and how to clean the area without rubbing the eye.",
    ),
    "B029": (
        "Driving requires adequate vision, comfort, alertness and legal fitness; glare, drops, lighting and the journey itself can affect safety.",
        "A reported average return time or a good result in one eye is not clearance to drive.",
        "Arrange a ride until the treating clinician confirms it is safe, and avoid driving at night if glare or blur affects your judgment.",
    ),
    "B030": (
        "Rainy weather does not by itself determine procedure suitability; infection, eye-surface condition, travel, hygiene and follow-up are more useful questions.",
        "Humidity or monsoon season should not be used to promise that treatment is safe or to delay necessary care without clinical advice.",
        "Ask how to protect the eye from dirty water, crowded travel and active conjunctivitis, and reschedule if the clinic advises an examination first.",
    ),
    "B031": (
        "A shield or protective measure is intended to reduce accidental rubbing or pressure while sleeping; the exact method and duration are clinic-specific.",
        "There is no universally best sleeping position, and waking with a symptom should not be self-diagnosed as harmless.",
        "Use the supplied protection as directed, avoid touching the eye and call the treating team if pain, discharge or vision change develops.",
    ),
    "B032": (
        "The ocular surface and corneal nerves can influence tear symptoms after refractive surgery; dryness may also have causes that existed before treatment.",
        "The label 'common' does not mean symptoms can be ignored, and a timeline cannot predict how long one person's discomfort will last.",
        "Describe baseline symptoms and medicines during screening, follow prescribed care and ask what change should prompt a review rather than adding drops yourself.",
    ),
    "B033": (
        "Halos or glare can relate to healing, tear film, prescription, lighting or other eye findings; a symptom's pattern and change over time matter.",
        "Calling every ring around a light normal can miss a problem, while an online symptom list cannot diagnose the cause.",
        "Record when glare occurs and whether it is worsening, avoid unsafe night driving and seek prompt advice for sudden or severe changes.",
    ),
    "B034": (
        "Vision can fluctuate for several reasons, including the eye surface and healing, but timing alone does not identify the cause.",
        "A day-one blur chart is not a promise that worsening or persistent blur is harmless until a stated month.",
        "Follow the planned review schedule and contact the clinic promptly for sudden decline, significant pain or a change that concerns you.",
    ),
    "B035": (
        "A later prescription change may reflect regression, natural aging, lens changes, measurement variation or another eye condition.",
        "It should not automatically be blamed on screens, and an enhancement is not the only explanation or a guaranteed next step.",
        "Ask for a fresh examination and comparison with earlier records before discussing further treatment, glasses or monitoring.",
    ),
    "B036": (
        "Serious vision-threatening complications are possible with eye procedures; individual risk depends on procedure, findings, care and follow-up.",
        "Reassuring language without a source or a precise risk number can be misleading; no screening checklist makes risk zero.",
        "Ask for the clinic's consent information, the risks relevant to your measurements and a clear urgent-contact plan.",
    ),
    "B037": (
        "Long-term vision reflects the original procedure and later changes such as presbyopia, cataract, retinal disease or a changing prescription.",
        "A decade-old study may use different technology or patient selection; an outcome at one time point does not predict an individual's future.",
        "Ask which long-term evidence applies to the proposed technique and what routine eye care remains important after refractive surgery.",
    ),
    "B038": (
        "A small red patch may come from a surface blood vessel, but only an examination can distinguish that from other causes.",
        "A suction-ring explanation should not be treated as a diagnosis when redness is painful, worsening or accompanied by discharge or vision change.",
        "Take note of when it appeared and contact the treating team if it is severe, changes or worries you; seek urgent care for sudden vision loss.",
    ),
    "B039": (
        "Ectasia describes progressive corneal shape change after tissue alteration; risk assessment uses multiple measurements and the planned treatment.",
        "Good screening can reduce avoidable risk but cannot guarantee that ectasia will never occur or that one test predicts every case.",
        "Ask what the maps show, how uncertainty is handled and what follow-up or specialist review would be appropriate if the cornea changes.",
    ),
    "B040": (
        "LASIK, Femto LASIK, Contoura, SMILE, PRK and ICL act differently; some reshape cornea, while ICL places a lens inside the eye.",
        "There is no five-minute test or universal ranking that identifies the best option without measurements and confirmed local availability.",
        "Compare tissue effect, eye findings, recovery, risks, alternatives and written costs with the clinician, including waiting or keeping glasses.",
    ),
    "B041": (
        "SMILE product names can refer to different software, laser platforms or workflow; exact specifications depend on the device and jurisdiction.",
        "A shorter advertised laser time does not establish better vision, lower risk or availability at a particular clinic.",
        "Ask which exact platform is proposed, what evidence supports the claimed difference and whether the clinical choice changes for your eye.",
    ),
    "B042": (
        "A flap can be created with a mechanical microkeratome or femtosecond laser; both labels describe a step, not the whole care plan.",
        "The word 'bladeless' does not mean every part of surgery is blade-free or prove a universal safety advantage.",
        "Ask which instrument is used, how the surgeon interprets your maps and what the total plan's risks and alternatives are.",
    ),
    "B043": (
        "LASIK changes corneal tissue, while ICL adds an implantable lens; each requires different measurements, consent and long-term follow-up.",
        "A prescription such as minus eight is not a universal cut-off, and ICL is not automatically suitable when LASIK is not.",
        "Discuss corneal findings, anterior chamber measurements, retina, lens risks and continued glasses before choosing either route.",
    ),
    "B044": (
        "Recruitment standards can specify procedures, waiting periods or documentation differently by role and cycle; medical fitness is assessed separately.",
        "A prior-year notice, coaching-site summary or clinic statement cannot guarantee acceptance in a future defence or police medical.",
        "Download the current official notification, confirm the exact wording with the authorised board and discuss clinical timing before treatment.",
    ),
    "B045": (
        "After 45, near focus and the natural lens may change; corneal laser treatment and refractive lens exchange address different structures.",
        "Lens exchange is intraocular surgery and is not a simple longer-lasting LASIK or an automatic choice for everyone with reading blur.",
        "Ask how current lens clarity, retinal health, near and distance goals, future cataract care and alternatives affect the recommendation.",
    ),
    "B046": (
        "SILK and SMILE are procedure/platform names whose details and evidence may change; compare exact methods and published follow-up.",
        "A newer label does not prove that a technique is better, safer or available at the clinic where a reader is considering care.",
        "Ask which device and regulatory context is meant, what evidence exists for your type of prescription and whether waiting is reasonable.",
    ),
    "B047": (
        "Increasing cylinder, ghosting or frequent prescription changes can justify an eye examination, but these symptoms have several possible causes.",
        "Symptoms cannot diagnose keratoconus, and refractive surgery should not proceed on the assumption that a changing number is routine.",
        "Bring earlier prescriptions and ask whether corneal shape mapping, repeat testing or specialist assessment is needed before discussing treatment.",
    ),
    "B048": (
        "Cylinder describes astigmatic correction and axis describes its orientation; refraction, corneal shape and internal optics all inform planning.",
        "A printed cylinder value alone cannot show which laser or toric lens is suitable or predict a particular visual result.",
        "Ask how the measured axis and corneal map relate, which procedures are technically available and what residual correction may remain.",
    ),
    "B049": (
        "A changing adult prescription can reflect several factors; near work, outdoor habits and genetics are studied, but one person's cause cannot be inferred.",
        "Screens alone should not be blamed for progression, and a single annual change does not establish when the prescription will stabilize.",
        "Compare dated refractions and discuss eye health before any elective correction; ask what monitoring is appropriate while the number changes.",
    ),
    "B050": (
        "Night blur or glare can arise from prescription, astigmatism, dry eye, cataract, medication or lighting; symptoms overlap.",
        "New night-vision difficulty should not be assumed to be a glasses-coating problem or a sign that LASIK is needed.",
        "Describe when it happens, avoid driving if vision is unsafe and arrange an examination to identify the cause before choosing a fix.",
    ),
    "B051": (
        "A refractive procedure can change focusing power, but it does not necessarily change how the brain developed vision in an amblyopic eye.",
        "A clearer prescription is not a promise that visual acuity will become equal between eyes or that all amblyopia treatment is complete.",
        "Ask what the best-corrected vision is, what surgery could and could not change, and whether a specialist review is needed.",
    ),
    "B052": (
        "High myopia can be associated with retinal changes; floaters, flashes or a curtain-like shadow need attention according to urgency.",
        "A retina check is not a guarantee against future detachment, and routine floaters should not be used to diagnose a retinal hole online.",
        "Report new symptoms promptly and ask what retinal examination is appropriate before elective refractive treatment.",
    ),
    "B053": (
        "Screen-related strain and dry eye can overlap, with burning, blur or tiredness; breaks may ease strain but do not diagnose the surface.",
        "The 20-20-20 idea is a comfort habit, not a proven cure for dry eye or a guarantee of better LASIK results.",
        "Track symptoms, work conditions and lens use, ask for an ocular-surface assessment and follow specific treatment advice before surgery.",
    ),
    "B054": (
        "Presbyopia is an age-related loss of near focusing flexibility; distance correction does not stop that process.",
        "Monovision or blended vision may involve trade-offs in depth perception and comfort, and lens surgery has separate risks.",
        "Discuss reading tasks, try a reversible simulation if advised and compare glasses, contact lenses, laser options and lens-based care.",
    ),
    "B055": (
        "Myths often turn a conditional statement into an absolute: always safe, never safe, permanent, painless or suitable for everyone.",
        "Anecdotes and unsourced percentages cannot fact-check a medical claim or represent every procedure, patient group and technology generation.",
        "For each claim, ask for the source, date, procedure and limitation; discuss risks and alternatives with a qualified ophthalmologist.",
    ),
    "B056": (
        "A useful surgeon discussion covers registration, training, experience relevant to the proposed procedure, who reviews scans and who provides follow-up.",
        "A title, volume claim, ranking or testimonial alone cannot establish skill or prove that a recommendation suits a patient.",
        "Ask who examines and treats you, how the clinician handles a 'no', what complications are discussed and where to get a second opinion.",
    ),
    "B057": (
        "Studio lights, set schedules, contact lenses and close-up work can affect planning and comfort, but do not determine medical suitability.",
        "A procedure cannot guarantee perfect vision under every lighting condition or eliminate the need for eyewear in a profession.",
        "Discuss work dates, makeup or lens demands, travel and recovery instructions, and keep a contingency plan if the clinician advises waiting.",
    ),
    "B058": (
        "Long screen hours may aggravate dryness or fatigue; job demands influence breaks and timing, not which procedure is automatically best.",
        "There is no evidence-based universal 'screen-friendly' operation or fixed amount of leave that applies to every software professional.",
        "Describe your actual work setup, ask about surface symptoms and follow-up access, and plan return only around written clinical advice.",
    ),
    "B059": (
        "Contact sports, training calendars, protective equipment and collision risk can change the discussion about corneal procedures and recovery.",
        "SMILE or PRK should not be assumed best for every athlete, and a date for return to play needs individual clearance.",
        "Tell the surgeon about the sport and season, ask about impact precautions and verify any federation or employer rules separately.",
    ),
    "B060": (
        "Students need to consider eye stability, legal or policy requirements, exam calendars and the time needed for assessment and follow-up.",
        "Turning 18, finishing exams or having a visa or defence medical soon does not by itself establish suitability or a safe treatment date.",
        "Check current official rules, bring dated prescriptions and avoid scheduling around a deadline until the clinician explains the likely steps.",
    ),
    "B061": (
        "A consultation checklist works best when it captures the recommendation, evidence, alternatives, personal risks, written costs and follow-up contact.",
        "A long list cannot replace listening to the clinician's answers or asking a follow-up when something is unclear.",
        "Print or save the questions, leave space to record answers and request copies of relevant reports and the written plan.",
    ),
    "B063": (
        "Corneal thickness varies between people; ethnicity or nationality is not a substitute for measuring an individual's cornea and shape.",
        "A forum claim about Indian eyes cannot establish a population statistic or a person's risk without reliable, relevant evidence.",
        "Ask what your own maps show, how the data were measured and which factors—not assumptions about identity—inform the recommendation.",
    ),
    "B064": (
        "High cylinder requires careful refraction and corneal assessment; treatment choice also depends on axis, shape, stability and total eye health.",
        "No option is universally best for high astigmatism, and a particular cylinder number cannot rule in Contoura, SMILE, Femto or toric ICL.",
        "Ask whether keratoconus has been excluded, which procedures are available and what residual astigmatism or glasses need may remain.",
    ),
}


SHORT_ARTICLE_ADDITIONS = {
    "B023": ("Set up your first screen session", "Before opening a laptop, enlarge the text and choose a comfortable viewing distance so you do not lean forward and stare. Start with one short task rather than a full working day. Keep any prescribed drops accessible, but follow their written schedule rather than adding doses because a screen feels tiring. If symptoms interrupt the task, stop and rest instead of increasing brightness or pushing through discomfort. Note whether the problem involves one eye or both, and whether it improves away from the screen; share that pattern with the treating team."),
    "B025": ("Plan the first activity separately", "Describe your actual exercise to the surgeon rather than asking only whether you can return to the gym. A gentle walk, heavy lifting, a dusty outdoor run and a contact-sport match involve different exposures. Ask which movement, environment or impact risk matters for your procedure. Write down the restriction and the review point instead of turning a general online timeline into permission. If your usual session combines several activities, discuss each one. Returning gradually also makes it easier to notice symptoms and stop before the activity becomes difficult to manage."),
    "B026": ("Separate water exposure from exercise", "When asking about swimming, explain whether you mean a pool, open water, a splash park or simply being near water with family. Water quality, splashing and the chance of rubbing the eye are separate questions from physical exertion. Do not assume goggles make an activity acceptable before clearance. Ask the clinic what to do if water enters the eye accidentally, and keep its contact instructions available during travel. A planned swimming holiday may need a different surgery date so that follow-up and recovery are not rushed to meet the booking."),
    "B028": ("Review products and removal habits", "Bring a list of the eye products you usually use, including mascara, eyeliner, false-lash adhesive, contact lenses and cleansers. Permission to restart one product does not automatically cover all of them. Ask about application, removal and whether an old product should be replaced. Removing makeup can involve pressure and rubbing even when application seems gentle. Avoid trying a new cosmetic during recovery without checking first, because irritation may be difficult to distinguish from a healing concern. Keep the clinic informed if a product causes stinging, redness or persistent discomfort."),
    "B029": ("Check the demands of your route", "A familiar daytime journey and an unfamiliar night drive are not equivalent tests of vision. Tell the clinician about motorway driving, delivery work, long shifts, rain and glare rather than asking only for a general return date. Ask whether your measured vision meets the applicable driving requirement and whether any correction is still needed. Do not use a brief comfortable trip as proof that every driving condition is safe. Arrange another driver for follow-up visits until the treating team has assessed you and you feel able to manage the real journey."),
    "B031": ("Prepare the sleeping space beforehand", "Put the clinic's written instructions, prescribed medicines and contact number somewhere easy to reach before the first night. If a protective shield is prescribed, ask how it should be positioned and what to do if it comes loose. Discuss sleeping habits that might press against the eye, including shared bedding or a pet sleeping nearby. These practical details do not replace procedure-specific advice. If you wake with unexpected pain or a meaningful change in vision, follow the urgent contact instructions rather than assuming that sleep position explains the symptom."),
    "B034": ("Describe the blur rather than naming a cause", "When contacting the team, explain when the blur began, whether it is constant or fluctuating, and whether it affects one eye or both. Mention pain, redness, light sensitivity or discharge and whether the vision is getting worse. If the change is sudden or significant, seek urgent assessment rather than waiting to collect a longer symptom diary. A description can help the clinic decide the next step, but it cannot diagnose the cause remotely. Do not add non-prescribed drops or restart contact lenses to see whether the blur improves."),
    "B038": ("Record associated symptoms clearly", "A visible red area can attract attention, but the presence or absence of pain and a change in vision also matters. Tell the treating team when you first noticed it and whether its appearance is changing. Follow their instructions about sending a photograph through an approved channel; a photograph alone cannot assess the inside of the eye. Avoid comparing its size with online pictures to decide whether care is needed. If the redness accompanies worsening pain, discharge or reduced vision, use the urgent advice pathway supplied after your procedure."),
    "B049": ("Bring a prescription history to the examination", "Collect older spectacle prescriptions with their dates if you have them, and note whether they were measured before or after pupil-dilating drops. Record changes in contact-lens use, medicines, general health and the situations where blur is most noticeable. Do not assume that different numbers from two providers prove rapid progression, because the examination conditions may differ. Ask the clinician whether repeat measurements or additional investigations are needed. A decision about refractive surgery should use a documented pattern of stability, not the impression that the newest glasses feel stronger."),
    "B050": ("Separate night symptoms from daytime clarity", "Describe whether the difficulty is glare, halos, starbursts, ghost images, reduced contrast or an inability to read signs. Mention whether it occurs with glasses, contact lenses or both, and whether one eye seems different. Check that the lenses are clean and undamaged, but do not assume a coating or stronger prescription is the answer. An examination may identify a different cause that needs attention. If the symptoms affect driving, arrange a safer travel option until they are assessed rather than testing your limits on a busy road."),
    "B053": ("Compare the pattern across ordinary activities", "Notice whether symptoms occur only during focused screen work or also during reading, travel, time in air conditioning and outdoor activity. Record whether blinking or stepping away changes comfort, without using that response as a self-diagnosis. Bring the names of any drops you already use and explain whether they were prescribed. Eye strain and dry-eye symptoms can overlap, and another condition may also be involved. A useful consultation connects the symptom pattern with examination findings instead of choosing a diagnosis from a single online checklist or product advertisement."),
    "B055": ("Check the source of each claim", "For a claim that worries you, save the wording and identify whether it came from a clinical source, an advertisement, a forum or a personal story. Ask what procedure and patient group it describes and whether it states its limitations. A successful outcome for one person cannot guarantee your result, just as one difficult experience cannot predict every outcome. Bring conflicting claims to the consultation and ask for the evidence behind the recommendation. The option to postpone surgery remains valid while questions about benefits, risks or alternatives are unresolved."),
}


def main() -> None:
    if not WORKBOOK.exists():
        raise SystemExit(f"Workbook not found: {WORKBOOK}")
    with zipfile.ZipFile(WORKBOOK) as book:
        blogs = workbook_rows(book, 7)[2:]
        faqs = workbook_rows(book, 8)[2:]
    statements = [
        "-- Workbook content is visible as published education; published public content is indexable.",
        "-- Never add clinician-review attribution unless an actual clinician completed the review.",
        "-- This seed only upserts workbook articles and FAQs; unrelated records are preserved.",
        "",
    ]
    expected_angle_ids = {row["A"] for row in blogs if row["A"] != "B062"}
    missing_angle_ids = expected_angle_ids - set(ARTICLE_ANGLES)
    if missing_angle_ids:
        raise SystemExit(f"Missing topic-specific article copy for: {', '.join(sorted(missing_angle_ids))}")
    for index, row in enumerate(blogs):
        slug = row["D"].strip("/").split("/")[-1]
        title, excerpt, category = row["C"].strip(), row["H"].strip(), row["B"].strip()
        seo_title, seo_description = row["F"].strip(), row["H"].strip()
        primary = row["J"].strip()
        related = [part.strip() for part in row["K"].split(",") if part.strip()]
        body = hindi_body(row) if row["A"] == "B062" else english_body(row, index)
        if row["A"] in SHORT_ARTICLE_ADDITIONS:
            heading, addition = SHORT_ARTICLE_ADDITIONS[row["A"]]
            body += "\n\n## " + heading + "\n\n" + addition
        count = word_count(body)
        target_min, target_max = [
            int(part.replace(",", "").strip()) for part in row["N"].split("-")
        ]
        if count < target_min:
            body = body + "\n\n" + article_decision_note(row)
            count = word_count(body)
        if count < target_min or count > target_max:
            raise SystemExit(
                f"{slug}: {count} words; workbook range is {target_min}-{target_max}"
            )
        keywords = ", ".join([primary] + related)
        values = [slug, title, excerpt, body, category, "Sentra Editorial Team", seo_title, seo_description, keywords]
        statements.append(
            "INSERT INTO articles (slug,title,excerpt,body,category,author,published_at,status,seo_title,seo_description,seo_keywords) VALUES ("
            + ",".join(sql(value) for value in values[:6])
            + ",NOW(),'published',"
            + ",".join(sql(value) for value in values[6:])
            + ") ON DUPLICATE KEY UPDATE "
            + "title=VALUES(title),"
            + "excerpt=VALUES(excerpt),"
            + "category=VALUES(category),"
            + "published_at=COALESCE(articles.published_at,VALUES(published_at)),"
            + "status='published',"
            + "seo_title=VALUES(seo_title),"
            + "seo_description=VALUES(seo_description),"
            + "seo_keywords=VALUES(seo_keywords),"
            + "body=VALUES(body);"
        )
        statements.append(
            "UPDATE articles SET seo_keywords=" + sql(keywords)
            + " WHERE slug=" + sql(slug) + " AND status='draft' AND seo_keywords IS NULL;"
        )
        statements.append(
            "UPDATE articles SET status='published',published_at=COALESCE(published_at,NOW())"
            + " WHERE slug=" + sql(slug) + " AND status='draft' AND seo_keywords=" + sql(keywords)
            + " AND reviewed_by IS NULL;"
        )
        print(f"{slug}: {count} words")
    for row in faqs:
        question, answer = row["C"].strip(), row["D"].strip()
        category = row["B"].strip() or "General"
        placement = row["E"].strip().split(",")[0].strip()
        if placement.lower() == "home":
            page_slug = ""
        else:
            page_slug = placement.strip("/").split("/")[-1]
        sort_order = int(row["A"]) if row["A"].isdigit() else 0
        statements.append(
            "INSERT INTO faqs (question,answer,grouping,page_slug,sort_order,status) SELECT "
            + ",".join([sql(question), sql(answer), sql(category), sql(page_slug), str(sort_order), "'published'"])
            + " WHERE NOT EXISTS (SELECT 1 FROM faqs WHERE question=" + sql(question) + ");"
        )
        statements.append(
            "UPDATE faqs SET answer=" + sql(answer)
            + ",grouping=" + sql(category)
            + ",page_slug=" + sql(page_slug)
            + ",sort_order=" + str(sort_order)
            + ",status='published' WHERE question=" + sql(question) + ";"
        )
    statements.append(
        "UPDATE articles SET body=REPLACE(body,"
        + sql("## Frequently asked questions\nQ:")
        + "," + sql("## Frequently asked questions\n\nQ:")
        + ") WHERE status='published' AND body LIKE '%## Frequently asked questions%';"
    )
    OUTPUT.write_text("\n\n".join(statements) + "\n", encoding="utf-8")
    print(f"Wrote {len(blogs)} published article records and {len(faqs)} FAQ source rows to {OUTPUT}")


if __name__ == "__main__":
    main()
