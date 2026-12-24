# Source evaluation

Evaluate before you synthesize. A source's place in the hierarchy is where you start, not the verdict.

## Per source

| Check | Look for | Lowers trust |
|---|---|---|
| Design | SR/MA > RCT > cohort/case-control > case series > lab/animal > opinion | Lab or animal data used for a human-effect claim |
| Population | Who was studied (age, skin type, sex, health, country) and whether it matches Iranian shoppers | Only a narrow group (e.g. Japanese women 40–60) generalised to everyone |
| Size and duration | Participants per arm, follow-up length | Under ~30 per arm, under 4 weeks for skin or hair outcomes |
| Comparator | Placebo or vehicle, active comparator, none | No control; before/after only |
| Outcome | Measured (sebum meter, lesion count, serum level, fracture rate) vs self-reported; clinically meaningful | Surrogate or self-rated only; "statistically significant" but tiny |
| Bias | Randomisation, blinding, dropouts, funding by the product's maker, author conflicts | Industry-funded with no independent replication; high dropouts |
| Formulation | The tested concentration, form and vehicle | A product in Hutana's catalog differs from the one tested |
| Date | Is it superseded by a newer review or guideline? | Older than a guideline that changed advice |
| Status | Retraction, expression of concern, errata (`literature.py verify`) | Any retraction: drop it |
| For reviews | Number and quality of included studies, heterogeneity, the authors' own certainty (GRADE) | "Low" or "very low" certainty; few small studies |

Write each source's main findings, limitations and relevance in the ledger in one or two plain sentences each.

## Per claim

Grade every claim the article will make:

| Level | Meaning | How the article says it |
|---|---|---|
| **A, established** | Consistent SR/MA or guideline recommendation | Plain statement with citation: «… کمک می‌کند [۱].» |
| **B, promising** | One good RCT or consistent smaller trials | «در چند مطالعهٔ کوچک … دیده شده است [۲، ۳]؛ هنوز پژوهش‌های بزرگ‌تری لازم است.» |
| **C, preliminary** | Lab, animal, pilot, observational only | «شواهد اولیه … نشان می‌دهد؛ این نتایج هنوز در انسان تأیید نشده است [۴].» |
| **D, unsupported** | No evidence, or evidence against | Only as a misconception: «این باور رایج است، اما شواهدی آن را تأیید نمی‌کند [۵].» |
| **Conflicting** | Good studies disagree | Say both and why they may differ (dose, population, design). |

Keep the claim table (`C1…Cn`: claim, level, sources, note) in `knowledge.md`; the research report shows it.

## Red flags to report, not hide

- The only evidence is funded by the brand or ingredient maker.
- A popular claim (in Iranian shops or social media) has no support or contrary support.
- Doses or concentrations in studies far from what cosmetic or OTC products contain.
- Safety signals: allergy, photosensitivity, interactions, upper intake limits, pregnancy and breastfeeding, children.
