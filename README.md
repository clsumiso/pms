# Central Luzon State University - Procurement Management System

Central Luzon State University - Procurement Management System is a web-based enterprise resource planning solution built to support internal administrative operations, institutional procurement, document-based approvals, and downstream purchasing activities. It is meant to help offices move from manual, fragmented, and paper-heavy processing into a centralized system where requests, approvals, quotations, purchase orders, and related records can be tracked in one place.

This README is written for both developers and general readers so that anyone opening the repository can quickly understand what the software is for, how the procurement lifecycle works inside the solution, and where the main logic lives in the codebase.

## What This Software Is Meant To Do

At a business level, this software is meant to manage internal operational workflows with strong emphasis on procurement planning and purchasing execution.

The solution is intended to:

- centralize internal transaction records and supporting documents
- guide requests through defined approval stages
- translate approved planning documents into actionable purchasing records
- manage supplier quotation and evaluation activities
- support purchase order preparation and tracking
- improve visibility for requesters, reviewers, procurement staff, BAC-related participants, and finance-side users

Instead of treating procurement as a single document, the system treats it as a connected lifecycle. A plan becomes a request, the request becomes a canvass or quotation activity, the quotation activity becomes a recommendation, and the approved recommendation becomes a purchase order that can then be monitored until completion.

## Core Solution Scope

The repository contains multiple modules, but the strongest custom solution area in the current codebase is the procurement-to-purchase pipeline.

That pipeline can be understood as:

1. PPMP creation and approval
2. conversion of an approved PPMP into a Purchase Request
3. RFQ preparation and supplier canvassing
4. quotation encoding and comparison
5. Technical Working Group or buyer-side review and recommendation
6. signature and approval progression for the RFQ outcome
7. abstract generation for supplier comparison and award basis
8. purchase order preparation from finalized procurement data
9. accounting-side funds verification and PO monitoring
10. tracking of delivery-related completion checkpoints

This is what gives the software its institutional value. It does not stop at encoding a request. It follows the request through review, procurement action, supplier selection, and purchasing follow-through.

## End-to-End Procurement Process

The clearest way to understand this system is to follow the life of a procurement transaction from the first planning document to the later purchasing stage.

### 1. PPMP: Project Procurement Management Plan

The process begins with the PPMP. In the system, the PPMP acts as the planning and justification document for procurement needs. It captures the requested items, estimated costs, project purpose, expected timing, fund source, and the overall procurement context before downstream transaction records are created.

In practical terms, the PPMP answers questions such as:

- What is being requested?
- Why is it needed?
- Which office or department is requesting it?
- What is the estimated budget?
- When is procurement expected to start and end?
- What delivery timing is expected?
- What procurement mode is being considered?

The PPMP is not only a data-entry form. It is the formal starting point of the procurement lifecycle.

### 2. PPMP Approval Workflow

The procurement module shows that PPMP records move through a staged approval flow rather than being approved in one step. Based on the current codebase, the workflow includes stages such as:

- Draft
- End-user signing
- Department Head review
- BAC Secretariat review
- Fund verification
- Financial Management review
- Vice President recommending approval
- BAC final processing
- President approval
- Completion and recording

This staged structure is important because it means the system is built for formal institutional routing. A PPMP can be reviewed, returned, approved, rejected, or moved forward depending on the acting office and the current stage.

For readers outside development, this means the software is designed to reflect real approval chains rather than simplified single-click approvals.

### 3. Annual Procurement Planning Context

The procurement module also includes an annual procurement planning view. This indicates that the software is not only concerned with isolated requests, but also with how individual PPMP entries fit into a broader procurement planning cycle.

This helps the solution serve both:

- transaction-level needs, where a staff member creates one request
- oversight-level needs, where planners and reviewing offices need visibility across many requests

### 4. From Approved PPMP to Purchase Request

Once a PPMP is sufficiently approved, the next major operational transition is the creation of a Purchase Request, or PR.

This is a major step in the lifecycle because the PPMP is primarily planning-oriented, while the PR becomes the actionable procurement record used for execution. The repository already contains data and module references showing approved PPMP records being converted into purchase requests.

Conceptually, this transition means:

- the procurement need has already been planned and justified
- the request is ready to move into actual procurement handling
- the request becomes part of the purchasing and canvassing workflow

In other words, PPMP is the planning foundation, while PR is the transaction that drives actual procurement processing.

### 5. Purchase Request as the Working Procurement Record

After creation, the Purchase Request becomes the main working record for procurement activity.

This PR stage is where users and procurement staff begin handling activities such as:

- request review and tracker updates
- RFQ preparation
- supplier service or distribution tracking
- quotation encoding
- review and recommendation
- downstream generation of abstracts and purchase order outputs

The codebase shows dedicated PR list, detail, tracker, and workflow-related pages, which means the PR is treated as a living workflow document rather than a static record.

### 6. RFQ: Request for Quotation Stage

After the PR is ready for canvassing or supplier comparison, the process moves into the RFQ stage.

This is one of the most detailed areas in the repository. The RFQ flow is clearly designed as a multi-part workspace rather than a simple printable form.

The current implementation shows support for:

- RFQ draft preparation
- served vendor tracking
- quotation entry and saving
- Technical Working Group participation
- buyer-side recommendation path
- RFQ review and locking
- RFQ signature progression
- printable RFQ output

This matters because in real procurement work, the RFQ stage is where the organization begins collecting supplier responses and comparing offers before a recommendation is finalized.

### 7. Served Vendors and Supplier Outreach

Inside the RFQ stage, the solution includes a served-vendors step. This is where the system records which vendors or suppliers were served or included in the RFQ process.

This gives the software traceability around supplier outreach by helping answer questions such as:

- Which vendors received the RFQ?
- Were vendor matches saved correctly?
- Are the same vendors still tied to the record after later quotation updates?

For process visibility, this is important because procurement staff and auditors often need to confirm that quotation requests were actually distributed to the intended vendors.

### 8. Quotation Encoding and Comparison

Once vendors are served, the next operational step is quotation entry. The repository includes quotation-saving logic and vendor-linked quotation item handling, which indicates that the system supports structured comparison of vendor offers.

This stage allows users to record supplier responses such as:

- offered item description
- unit price
- total price
- vendor-specific offer information
- delivery-related terms

This is the point where procurement stops being a request-only process and becomes an evaluative comparison process.

For readers, this means the software is not only tracking internal approvals. It is also capturing market or supplier response data needed for actual decision-making.

### 9. TWG Review and Recommendation

The RFQ process includes a Technical Working Group review path. The repository shows:

- selection of TWG participants
- a dedicated review stage
- recommendation marking
- finalize and lock actions
- retract and reopen capability

This means the system supports collaborative technical evaluation before a final supplier recommendation is locked.

In practice, this stage is meant to answer questions such as:

- Which supplier offer is technically acceptable?
- Which quotation should be recommended?
- Is the recommendation sufficiently reviewed before finalization?

The presence of a reopen path is also important. It shows the software expects real-world cases where procurement review must be corrected or revisited before final commitment.

### 10. Buyer-Only Recommendation Path

The repository notes also indicate a buyer-side recommendation path for cases where TWG involvement may not be used.

That means the software is flexible enough to support:

- RFQs that require formal TWG participation
- RFQs that can proceed through buyer-side evaluation only

This is useful for different procurement scenarios and helps the system adapt to different internal policies or thresholds.

### 11. RFQ Signature and Approval Progression

After review and recommendation, the system includes an RFQ signature stage. The codebase indicates:

- a standalone RFQ signature page
- next-signer notifications
- a `My RFQ Signatures` view
- role-aware access for active signers

This stage formalizes the recommendation outcome. It means the solution does not treat evaluation as complete until the needed signatories have acted.

For general readers, this is the point where the recommended procurement result moves from review status into formally acknowledged or signed status.

### 12. Abstract of Quotation

The repository includes an abstract printable tied to the RFQ result. This abstract appears to function as the supplier comparison summary and award-basis document.

The current implementation suggests the abstract is used to show:

- PR-linked item details
- vendor-by-vendor comparison blocks
- supplier totals
- recommended vendor or award basis
- comparison context that supports the selection outcome

This is an important bridge document because it translates raw quotations into a summary that decision-makers can review more easily.

### 13. From RFQ Outcome to Purchase Order

Once the RFQ recommendation and related steps are completed, the process moves toward purchase order preparation.

The `purchase_order` module clearly shows that the system uses finalized procurement data as upstream input for PO work. The current implementation includes references to:

- PPMP number
- PR number
- RFQ reference
- abstract preview
- vendor-specific PO encoding

This means the purchase order is not being encoded in isolation. It is intentionally connected to the earlier PPMP, PR, and RFQ stages so the document trail remains continuous.

### 14. Purchase Order Encoding

The purchase order module includes a dedicated encoding workspace where users can prepare a PO using selected quotation data. Based on the current views and models, this stage supports:

- vendor-scoped PO preparation
- quotation-linked line item selection
- PO number handling
- signatory assignment
- generation of a module-owned PO printable
- preservation of upstream procurement references

This is a critical control point because it turns the chosen supplier recommendation into an actual purchasing document.

### 15. Purchase Order Dashboard and Monitoring

The solution does not stop after PO creation. The module includes:

- PO dashboard
- Pending PR to PO queue
- All Purchase Order listing
- monitoring view
- discussions and notifications for authorized participants

This shows that purchase order handling is treated as an ongoing operational stage, not just a printable output.

For offices managing many transactions, this is important because they need visibility into which PRs are waiting for PO preparation, which POs are already created, and what their current status is.

### 16. Accounting Funds Verification

The PO module notes and implementation also show a funds-review or accounting verification stage. This indicates that after PO creation, the transaction may still require finance-side confirmation before it is considered fully ready for the next step.

The repository mentions:

- accounting signatory selection
- funds-review access controls
- certification checks
- accounting-side comments or discussion

This reinforces that the system models procurement as an inter-office process. Procurement staff, BAC-related participants, and accounting users each have distinct roles in moving the record forward.

### 17. Delivery and Completion Visibility

The PO monitoring implementation includes references to delivery-related information, inspection or receipt-related dates, and committed delivery periods. This suggests that the software is also intended to provide later-stage visibility after PO issuance, including whether delivery has been completed or at least recorded.

Even where final lifecycle rules may still be evolving, the codebase clearly shows the intention to monitor the procurement record beyond supplier selection and into execution follow-through.

## Why This Process Design Matters

This software is valuable because it connects process stages that are often separated in many organizations.

Instead of keeping planning, request preparation, quotation handling, recommendation, purchase order preparation, and follow-up in separate tools or spreadsheets, the solution attempts to connect them into one traceable chain.

That means a reader can understand the system as a process platform with the following logic:

- PPMP defines the planned need
- PR activates the operational procurement request
- RFQ gathers and compares supplier responses
- TWG or buyer review identifies the recommended result
- signatures formalize the recommendation
- abstract summarizes the basis for selection
- PO converts the approved outcome into a purchasing document
- accounting and monitoring steps continue the lifecycle afterward

## Modules That Support This Workflow

The most relevant modules for the procurement lifecycle are:

- `modules/procurement`
  Handles PPMP records, approval stages, annual planning views, and procurement-specific access and dashboards.

- `modules/procurement_request`
  Handles Purchase Request workflow, RFQ workspaces, signatures, abstracts, and broader PR tracking behavior.

- `modules/purchase_order`
  Handles PO preparation, PO printing, PO monitoring, accounting verification flow, and PO-related collaboration.

- `modules/item_catalog`
  Provides shared item master data used across PPMP, PR, and future supplier-linked flows.

- `modules/backup`, `modules/exports`, and `modules/report_builder`
  Support operational reliability, extraction, and reporting around the solution.

- `modules/openai`
  Provides AI integration capability for related application features and settings.

## Intended Audience of the Software

This solution is meant for more than one type of reader or user.

### For operational users

The software is meant to give staff a structured system for creating requests, routing approvals, comparing quotations, and tracking procurement status.

### For managers and approvers

The software provides visibility into where records are in the approval chain and what actions or reviews are pending.

### For procurement and BAC-side users

The software supports supplier-facing and evaluation-facing tasks such as RFQ handling, quotation comparison, review progression, abstract generation, and PO preparation.

### For accounting or finance-side users

The software supports verification and signoff steps tied to purchasing readiness and record progression.

### For developers

The software provides a modular codebase where institution-specific workflow rules are implemented in feature modules instead of being scattered everywhere in the core application.

## Repository Structure

The repository is organized in a way that separates framework/runtime code, application configuration, business modules, assets, and SQL resources.

```text
pms/
|-- application/     Main application code, configuration, views, libraries
|-- assets/          Public static assets and compiled frontend files
|-- modules/         Custom business modules and workflow packages
|-- resources/       Frontend source files and components
|-- sql/             Database schema and seed/reference scripts
|-- system/          Framework/runtime core files
|-- uploads/         Uploaded and generated files
|-- temp/            Temporary runtime files
|-- documentation/   Supplemental documentation artifacts
|-- _install/        Installation and bootstrap scripts
|-- index.php        Main entry point
```

### `application/`

Contains application-level configuration and shared runtime logic. Developers should especially review:

- `application/config/config.php`
- `application/config/database.php`
- `application/config/app-config.php`
- `application/config/app-config-sample.php`

### `modules/`

This is the most important directory for understanding solution behavior. Current module directories include:

- `_purchase_orders`
- `backup`
- `exports`
- `goals`
- `ideal`
- `item_catalog`
- `menu_setup`
- `openai`
- `procurement`
- `procurement_request`
- `purchase`
- `purchase_order`
- `report_builder`
- `surveys`
- `theme_style`

If someone wants to understand the institutional workflow rules, this is the best place to start.

### `resources/` and `assets/`

`resources/` contains frontend source files, while `assets/` contains compiled or publicly served frontend files and libraries.

### `sql/`

Contains database scripts, including ERP schema files and procurement-related table definitions and seed data.

## Technical Stack

The current repository indicates the following technical direction:

- PHP 8.1 or higher
- MySQL-compatible database
- CodeIgniter-style application structure
- modular PHP feature organization
- Laravel Mix for asset compilation
- Tailwind CSS, Sass, Less, and PostCSS for frontend styling workflow
- Vue.js for selected interactive frontend components

## Local Setup Guidance

Developers setting up the project locally should review:

- `application/config/app-config-sample.php`
- `application/config/app-config.php`
- `application/config/database.php`

The sample configuration shows the main required values, including:

- base URL
- encryption key
- database hostname
- database username
- database password
- database name
- session storage settings
- CSRF-related settings

The repository also includes `_install/` scripts that may assist with environment setup.

## Frontend Build Commands

The repository includes a `package.json` with common frontend build commands:

- `npm run dev`
- `npm run watch`
- `npm run hot`
- `npm run prod`
- `npm run build`

These commands are relevant when editing files in `resources/` and rebuilding frontend assets.

## How New Developers Should Read This Repository

A practical reading order is:

1. Review the config files in `application/config/`
2. Read `modules/procurement` to understand PPMP and approval logic
3. Read `modules/procurement_request` to understand PR, RFQ, and abstract workflow behavior
4. Read `modules/purchase_order` to understand PO preparation and finance-side follow-through
5. Review related SQL files in `sql/` to understand the data model
6. Review `resources/` only when working on frontend behavior or UI changes

## Summary

Central Luzon State University - Procurement Management System is meant to be a process-driven internal ERP platform with strong specialization in procurement planning, purchase request execution, quotation handling, evaluation, and purchase order management. Its main value is not just storing records, but connecting the full path from PPMP to PR to RFQ to recommendation to PO and later monitoring in one continuous workflow.

## Author

Raffy Pacate
