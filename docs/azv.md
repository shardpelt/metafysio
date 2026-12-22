# AZV: what we know

AZV is Aruba's public health insurer. The practice starts without it. When there is a contract, the app has to help with approvals and claims; the owner expects that to be the one big change after launch. This page keeps what we found, so nobody has to look twice.

Looked up on 21 December 2026, mostly in AZV's own yearly reports. Only parts of each long report were read, and what we know of the web portal is from 2016.

## The contract

- In writing, with the physiotherapist himself, who has to live on Aruba and be licensed there; for two years at most. ([criteria](https://archive.org/download/DWJZ-12.05AB03.090/1205AB03.090.pdf))
- 30 physiotherapists had one in 2024, 28 in 2023. AZV added physiotherapists and part-time contracts to shorten waiting times. ([report 2024](https://www.azv.aw/wp-content/uploads/2025/04/Jaarverslag-2024-UO-AZV.pdf))
- Talks about a new contract with the physiotherapists' association (AVF) began at the end of 2024. How they ended, we didn't find. (same report)

## The money

- A tariff per session, a possible extra for quality measured by indicators, and a yearly ceiling on sessions per physiotherapist: 3,210 in 2023. ([report 2023](https://www.azv.aw/wp-content/uploads/2024/04/Uitvoeringsorgaan-AZV-Gecombineerd-Financieel-Jaarverslag-2023-voor-publicatie.pdf))

## Approval before, claim after

- **Approval** (machtiging): the physiotherapist asks for it beforehand, almost always in AZV's web portal. ([report 2016](https://www.azv.aw/wp-content/uploads/2021/02/Gecombineerd-financieel-jaarverslag-2016-UO-AZV.pdf))
- The package was described as at most 9 treatments, on a referral or after AZV's approval. ([Nivel](https://www.nivel.nl/sites/default/files/bestanden/1004005.pdf))
- **Claims** go through the same portal. It checks them technically on upload, and rejected lines come back with the reason. (report 2016)
- About 98% of the costs of care reach AZV digitally. (reports 2023 and 2024)

## Checks of dossiers

- AZV looks at physiotherapists' dossiers from time to time and compares them with the KNGF guidelines, those of the Dutch physiotherapists' association. Applying them well earns the higher tariff. ([report 2017](https://www.azv.aw/wp-content/uploads/2021/02/A-30499-Uitvoeringsorgaan-AZV-Gecomineerd-financieel-verslag-2017_Publicatie-internet_.pdf))

## Not public

The file format of a claim, whether there is any API, and the exact fields of a request for approval. Only AZV can tell ([QUESTIONS.md](QUESTIONS.md), Z1 to Z3).

## What we do with it now

Our conclusion, not AZV's: two things are safe to build in from the first dossier, and cost nothing if the contract never comes.

- Notes structured along the KNGF guidelines.
- Per episode: the referral, the diagnosis, the approved number of visits, and the visits used. The last one is counted, not typed.

Nothing else is prepared for AZV until its answers are in.
