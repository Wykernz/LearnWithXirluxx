<?php

declare(strict_types=1);

return [
    'stage_number' => 2,
    'slug' => 'swe-level-2-core-cs',
    'title' => 'LEVEL 2: Core Computer Science',
    'description' => 'Master data structures, algorithms, object-oriented design, and relational database engineering.',
    'modules' => [
        [
            'number' => 2,
            'slug' => 'swe-m2-data-structures-algorithms',
            'title' => 'Module 2: Data Structures and Algorithms',
            'description' => 'Analyze how data layout and algorithmic choices govern speed, memory, and scalability.',
            'topics' => [
                ['title' => 'Arrays and Strings', 'core' => 'Contiguous memory structures with O(1) index access and O(n) middle insertion/deletion due to shifting.', 'system' => 'API result lists, text parsing, search tokens, and fixed buffers', 'tradeoffs' => 'Fast random reads and cache locality vs. costly mid-array insertions.'],
                ['title' => 'Linked Lists', 'core' => 'Pointer-connected nodes giving O(1) insertion/deletion at known positions with O(n) sequential lookup.', 'system' => 'LRU caches, undo chains, and streaming queues', 'tradeoffs' => 'Zero shifting on insert/delete vs. extra pointer memory and poor cache locality.'],
                ['title' => 'Stacks and Queues', 'core' => 'Restricted linear structures enforcing LIFO (call stack, undo) and FIFO (task queues, scheduling).', 'system' => 'Background job queues (Laravel queues), browser history, and bracket validation', 'tradeoffs' => 'Simple predictable ordering vs. no direct random access to middle items.'],
                ['title' => 'Hash Maps and Sets', 'core' => 'Hash-backed key-value and unique-value collections offering average O(1) lookup, insert, and delete.', 'system' => 'Deduplication, session stores, frequency counters, and in-memory caching', 'tradeoffs' => 'Near-instant lookups vs. unordered iteration and hash-collision worst cases.'],
                ['title' => 'Trees and Graphs', 'core' => 'Non-linear structures for hierarchies (DOM, file systems, BSTs) and networks (maps, dependencies, social graphs).', 'system' => 'HTML DOM, prerequisite graphs, database B-Tree indexes, and routing maps', 'tradeoffs' => 'Models complex relationships naturally vs. higher traversal and cycle-detection complexity.'],
                ['title' => 'Searching Algorithms', 'core' => 'Comparing linear search O(n) against binary search O(log n) on sorted collections.', 'system' => 'Autocomplete lookups, log timestamp slicing, and database index seeks', 'tradeoffs' => 'Binary search requires sorted data; linear search works on any unsorted sequence.'],
                ['title' => 'Sorting Algorithms', 'core' => 'Contrasting simple O(n^2) sorts with divide-and-conquer O(n log n) algorithms like Merge Sort and Quick Sort.', 'system' => 'Leaderboards, product price sorting, and report pagination', 'tradeoffs' => 'Merge Sort guarantees O(n log n) and stability using O(n) memory; Quick Sort sorts in-place faster on average.'],
                ['title' => 'Recursion (Algorithmic)', 'core' => 'Breaking trees, graphs, and divide-and-conquer problems into self-similar subproblems on the call stack.', 'system' => 'AST parsing, directory indexing, and divide-and-conquer algorithms', 'tradeoffs' => 'Clean recursive reasoning vs. call-stack memory depth limits.'],
                ['title' => 'Algorithm Design', 'core' => 'Core patterns including two pointers, sliding window, greedy choices, divide and conquer, and dynamic programming.', 'system' => 'Rate-limit sliding windows, booking overlap detection, and route optimization', 'tradeoffs' => 'Dynamic programming trades extra memory (memoization) for exponential speedups.'],
                ['title' => 'Big O Notation', 'core' => 'Analyzing asymptotic scaling (Big O, Big Omega, Big Theta; best, average, and worst cases).', 'system' => 'Evaluating query loops, batch jobs, and API endpoint scaling before launch', 'tradeoffs' => 'Ignores constant factors—measure real production data for small inputs.'],
                ['title' => 'Time and Space Complexity', 'core' => 'Evaluating CPU speed vs. memory usage tradeoffs to choose optimal structures and algorithms.', 'system' => 'Streaming large CSV exports, caching hot lookups, and low-memory workers', 'tradeoffs' => 'Caching speeds reads using RAM; streaming saves memory at slightly higher latency.'],
            ],
        ],
        [
            'number' => 3,
            'slug' => 'swe-m3-oop',
            'title' => 'Module 3: Object-Oriented Programming (OOP)',
            'description' => 'Design cohesive, maintainable classes and contracts using modern OOP principles.',
            'topics' => [
                ['title' => 'Classes and Objects', 'core' => 'Blueprints defining attributes and behaviors vs. concrete instances allocated in memory.', 'system' => 'Eloquent models, DTOs, services, and domain entities'],
                ['title' => 'Constructors', 'core' => 'Initialization methods ensuring valid starting state and required dependencies upon instantiation.', 'system' => 'Laravel service injection and immutable value objects'],
                ['title' => 'Encapsulation', 'core' => 'Bundling state and behavior while restricting direct external mutation (public/protected/private).', 'system' => 'Protecting wallet balances, stock quantities, and state transitions'],
                ['title' => 'Inheritance', 'core' => 'Reusing and extending parent behavior to model genuine "is-a" hierarchies.', 'system' => 'Base Laravel Controller and custom domain exceptions'],
                ['title' => 'Polymorphism', 'core' => 'Interacting with different classes through a shared interface so each executes its own behavior.', 'system' => 'Multi-LLM provider adapters and payment gateway drivers'],
                ['title' => 'Abstraction', 'core' => 'Hiding complex internal details behind simple interfaces so callers care about what, not how.', 'system' => 'Cache stores, mailers, queue drivers, and storage disks'],
                ['title' => 'Interfaces', 'core' => 'Contracts specifying required methods without dictating implementation, enabling loose coupling.', 'system' => 'AiProviderContract and CodeExecutionContract in Xirluxx'],
                ['title' => 'Composition', 'core' => 'Building complex objects by combining smaller focused objects ("has-a") for greater flexibility than deep inheritance.', 'system' => 'Orchestrators composing routers, retry policies, and loggers'],
                ['title' => 'SOLID Principles', 'core' => 'Five OOP design principles (SRP, OCP, LSP, ISP, DIP) that prevent brittle codebases.', 'system' => 'Large maintainable Laravel and TypeScript service layers'],
                ['title' => 'Dependency Injection', 'core' => 'Supplying dependencies externally rather than hardcoding them internally for decoupling and testability.', 'system' => 'Laravel service container resolving controllers, services, and mocked test doubles'],
            ],
        ],
        [
            'number' => 4,
            'slug' => 'swe-m4-database-fundamentals',
            'title' => 'Module 4: Database Fundamentals',
            'description' => 'Model reliable relational schemas, write accurate SQL, and optimize PostgreSQL queries.',
            'topics' => [
                ['title' => 'Relational Database Concepts', 'core' => 'Organizing structured data into schema-enforced tables (rows and columns) for integrity.', 'system' => 'Banking ledgers, order records, enrollments, and inventory systems'],
                ['title' => 'SQL Fundamentals', 'core' => 'Declarative querying (SELECT, WHERE, GROUP BY, ORDER BY, aggregates) to retrieve and summarize data.', 'system' => 'Admin dashboards, sales reports, and analytics queries'],
                ['title' => 'CRUD Operations', 'core' => 'Core persistence lifecycle: Create (INSERT), Read (SELECT), Update (UPDATE), Delete (DELETE).', 'system' => 'Every management system, CMS, and REST API'],
                ['title' => 'Primary and Foreign Keys', 'core' => 'Uniquely identifying rows and enforcing referential integrity across linked tables.', 'system' => 'Preventing orphan orders, enrollments, or audit entries'],
                ['title' => 'Database Relationships', 'core' => 'Modeling One-to-One, One-to-Many, and Many-to-Many (via junction tables) associations.', 'system' => 'Users, courses, tags, orders, and lesson prerequisites'],
                ['title' => 'Entity Relationship Diagrams (ERD)', 'core' => 'Visual blueprints of entities, attributes, and cardinality before writing schema SQL.', 'system' => 'System kickoff reviews and migration planning'],
                ['title' => 'Database Normalization', 'core' => 'Structuring tables (1NF, 2NF, 3NF) to eliminate redundancy and update/insert/delete anomalies.', 'system' => 'E-commerce catalogs, HR systems, and learning platforms'],
                ['title' => 'Joins and Subqueries', 'core' => 'Combining related rows across tables (INNER, LEFT, RIGHT, FULL) and nesting multi-step filters.', 'system' => 'Combining orders with customers, payments, and shipping status'],
                ['title' => 'Indexing', 'core' => 'Using lookup structures (e.g., B-Trees) on frequently queried columns to speed up reads while balancing write overhead.', 'system' => 'High-traffic user lookups, email uniqueness, and time-range logs'],
                ['title' => 'Transactions and ACID Properties', 'core' => 'All-or-nothing query units guaranteeing Atomicity, Consistency, Isolation, and Durability.', 'system' => 'Stock decrements, XP ledgers, bank transfers, and seat reservations'],
                ['title' => 'Query Optimization', 'core' => 'Reading EXPLAIN plans, preventing full table scans and N+1 queries, and fetching only needed columns.', 'system' => 'Keeping API p95 latency low as tables grow into millions of rows'],
            ],
        ],
    ],
];
