<?php

declare(strict_types=1);

return [
    'stage_number' => 3,
    'slug' => 'swe-level-3-software-engineering',
    'title' => 'LEVEL 3: Software Engineering',
    'description' => 'Think beyond syntax: engineer maintainable architectures, apply core design principles, and ship tested software.',
    'modules' => [
        [
            'number' => 5,
            'slug' => 'swe-m5-swe-principles',
            'title' => 'Module 5: Software Engineering Principles',
            'description' => 'Write clean, minimal, well-scoped software guided by timeless engineering principles.',
            'topics' => [
                ['title' => 'Problem-Solving and Logical Thinking', 'core' => 'Breaking vague problems into inputs, outputs, edge cases, and step-by-step logic before coding.'],
                ['title' => 'Requirements Analysis', 'core' => 'Turning stakeholder needs into clear, unambiguous, testable specifications.'],
                ['title' => 'Functional and Non-Functional Requirements', 'core' => 'What the system does (features) vs. how well it performs (speed, security, reliability, usability).'],
                ['title' => 'Software Development Life Cycle (SDLC)', 'core' => 'Structured stages (planning, design, build, test, deploy, maintain) in iterative/Agile delivery.'],
                ['title' => 'Clean Code', 'core' => 'Writing human-readable code with descriptive names, small focused functions, and minimal side effects.'],
                ['title' => 'Separation of Concerns', 'core' => 'Splitting UI, business logic, and data access so each layer handles one responsibility independently.'],
                ['title' => 'DRY (Don\'t Repeat Yourself)', 'core' => 'Keeping every business rule in one authoritative source of truth instead of copy-pasted duplicates.'],
                ['title' => 'KISS (Keep It Simple, Stupid)', 'core' => 'Choosing the simplest direct design that solves the problem without unnecessary cleverness.'],
                ['title' => 'YAGNI (You Aren\'t Gonna Need It)', 'core' => 'Implementing only current requirements rather than adding bloat for speculative future features.'],
                ['title' => 'SOLID Principles (System-Level)', 'core' => 'Applying high cohesion and loose coupling across modules so features extend safely.'],
                ['title' => 'Maintainability and Reusability', 'core' => 'Designing software that is safe to modify, debug, and extend months later without regressions.'],
            ],
        ],
        [
            'number' => 6,
            'slug' => 'swe-m6-architecture-system-design',
            'title' => 'Module 6: Software Architecture and System Design',
            'description' => 'Structure full applications and APIs with clear boundaries, patterns, diagrams, and scalability plans.',
            'topics' => [
                ['title' => 'Client-Server Architecture', 'core' => 'Splitting client interfaces (browsers/mobile) that request services from servers managing logic and data.'],
                ['title' => 'MVC Architecture', 'core' => 'Separating Model (data/rules), View (UI), and Controller (request coordination).'],
                ['title' => 'Layered Architecture', 'core' => 'Horizontal tiers (Presentation, Service, Domain, Data Access) communicating only with adjacent layers.'],
                ['title' => 'Monolithic Architecture', 'core' => 'Deploying one unified codebase/process, maximizing simplicity and speed early on.'],
                ['title' => 'Microservices Fundamentals', 'core' => 'Independently deployable domain services trading operational simplicity for independent scaling and team autonomy.'],
                ['title' => 'REST API Design', 'core' => 'Resource-based URLs, standard HTTP verbs (GET, POST, PUT, PATCH, DELETE), statelessness, and proper status codes.'],
                ['title' => 'Design Patterns', 'core' => 'Proven reusable templates across Creational (Factory, Singleton), Structural (Adapter, Facade), and Behavioral (Observer, Strategy) patterns.'],
                ['title' => 'UML Diagrams', 'core' => 'Standardized diagrams (Class, Sequence, Use Case, Activity) for communicating system design across teams.'],
                ['title' => 'High-Level Design (HLD)', 'core' => 'Macro architecture defining components, databases, caching, APIs, and cross-service data flow.'],
                ['title' => 'Low-Level Design (LLD)', 'core' => 'Micro blueprint detailing classes, interfaces, schemas, method signatures, and edge-case logic.'],
                ['title' => 'Scalability and Maintainability', 'core' => 'Planning growth with vertical vs. horizontal scaling, stateless services, load balancing, and clean boundaries.'],
            ],
        ],
        [
            'number' => 9,
            'slug' => 'swe-m9-testing-debugging',
            'title' => 'Module 9: Software Testing and Debugging',
            'description' => 'Build automated safety nets, analyze errors calmly, log context safely, and review code effectively.',
            'topics' => [
                ['title' => 'Testing Fundamentals', 'core' => 'Automated tests as a safety net catching regressions early and enabling confident refactoring.'],
                ['title' => 'Unit Testing', 'core' => 'Isolating small functions/classes with mocked dependencies for millisecond feedback.'],
                ['title' => 'Integration Testing', 'core' => 'Verifying components work together properly (e.g., API endpoints with a real test database).'],
                ['title' => 'End-to-End Testing', 'core' => 'Simulating full user journeys across UI, backend, and database for critical flows.'],
                ['title' => 'Test-Driven Development (TDD)', 'core' => 'Red-Green-Refactor loop to drive clean, testable design.'],
                ['title' => 'Debugging Techniques', 'core' => 'Binary search isolation, IDE debuggers, watch expressions, network inspectors, and minimal repros.'],
                ['title' => 'Error Analysis', 'core' => 'Reading stack traces properly, separating symptoms from root causes, and classifying error types.'],
                ['title' => 'Logging', 'core' => 'Structured contextual logs (DEBUG, INFO, WARN, ERROR) for diagnosing production failures.'],
                ['title' => 'Code Review', 'core' => 'Collaborative peer inspection for logic bugs, security risks, readability, and shared team knowledge.'],
                ['title' => 'Quality Assurance', 'core' => 'Combining automated test suites, manual exploratory testing, and acceptance criteria verification.'],
            ],
        ],
    ],
];
