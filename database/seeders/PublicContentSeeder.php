<?php

namespace Database\Seeders;

use App\Models\BlogPost;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Database\Seeder;

class PublicContentSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Software Engineering and Development',
                'slug' => 'software-engineering-development',
                'description' => 'Custom business software, enterprise applications, web-based management systems, mobile apps, automation, and integrations.',
                'icon' => 'Code2',
                'sort_order' => 1,
                'services' => [
                    [
                        'name' => 'Custom Business Software & Enterprise Applications',
                        'slug' => 'custom-business-software',
                        'short_description' => 'Tailored web and enterprise applications engineered around your exact operational workflows.',
                        'description' => 'We architect and build reliable, maintainable business software that replaces manual spreadsheets, connects departments, and scales with your organization.',
                        'business_problems' => [
                            'Fragmented spreadsheets and manual record-keeping across departments',
                            'Off-the-shelf software that does not match your operational processes',
                            'Lack of real-time visibility into operations, approvals, and reporting',
                        ],
                        'benefits' => [
                            'Streamlined workflows with role-based access and audit trails',
                            'Centralized database and accurate management reporting',
                            'Long-term maintainability with clean, documented engineering',
                        ],
                        'scope' => [
                            'Requirements discovery & architecture blueprint',
                            'Database design & API/backend engineering',
                            'Responsive web interface & user acceptance testing',
                            'Production deployment & team onboarding',
                        ],
                        'pricing_method' => 'quotation',
                        'currency' => 'NGN',
                        'estimated_duration' => '6–16 weeks',
                        'is_featured' => true,
                    ],
                    [
                        'name' => 'Business Process Automation & System Integration',
                        'slug' => 'business-process-automation',
                        'short_description' => 'Connect disparate tools, eliminate repetitive manual entry, and automate critical workflows.',
                        'description' => 'We integrate payment gateways, accounting tools, ERPs, messaging APIs, and internal systems into cohesive automated pipelines.',
                        'business_problems' => [
                            'Duplicate data entry across multiple disconnected platforms',
                            'Delayed notifications, approvals, and invoice reconciliation',
                        ],
                        'benefits' => [
                            'Reduced human error and faster turnaround times',
                            'Automated notifications and real-time data synchronization',
                        ],
                        'scope' => [
                            'Workflow audit & integration mapping',
                            'API connector & webhook engineering',
                            'Monitoring, retries & error alerting',
                        ],
                        'pricing_method' => 'quotation',
                        'currency' => 'NGN',
                        'estimated_duration' => '2–6 weeks',
                        'is_featured' => false,
                    ],
                ],
            ],
            [
                'name' => 'Website Development and Digital Solutions',
                'slug' => 'website-development-digital-solutions',
                'description' => 'Corporate websites, institutional portals, e-commerce platforms, CMS solutions, and performance optimization.',
                'icon' => 'Globe',
                'sort_order' => 2,
                'services' => [
                    [
                        'name' => 'Corporate & Institutional Website Development',
                        'slug' => 'corporate-website-development',
                        'short_description' => 'High-trust, fast-loading corporate websites built to communicate authority and convert enquiries.',
                        'description' => 'We design and engineer custom corporate and institutional websites with full content management, SEO foundations, and enquiry capture.',
                        'business_problems' => [
                            'Outdated or generic website that fails to represent your brand credibility',
                            'Poor mobile experience and slow page load times',
                            'Inability to update services, news, or portfolio without developer help',
                        ],
                        'benefits' => [
                            'Authoritative brand presentation tailored to your industry',
                            'Built-in CMS for effortless content updates',
                            'Search engine optimized architecture and lead capture',
                        ],
                        'scope' => [
                            'Information architecture & UI/UX design',
                            'Responsive frontend & CMS backend',
                            'SEO metadata, sitemap & analytics setup',
                            'Hosting deployment & SSL configuration',
                        ],
                        'pricing_method' => 'fixed',
                        'default_price' => '750000.00',
                        'usd_price' => '950.00',
                        'currency' => 'NGN',
                        'estimated_duration' => '3–6 weeks',
                        'is_featured' => true,
                    ],
                    [
                        'name' => 'E-Commerce Platforms & Digital Storefronts',
                        'slug' => 'ecommerce-platforms',
                        'short_description' => 'Secure online storefronts with inventory, order management, and local/international payments.',
                        'description' => 'End-to-end e-commerce systems supporting catalog management, checkout, payment gateway integration, and fulfillment tracking.',
                        'business_problems' => [
                            'Manual order handling over chat without inventory control',
                            'Unreliable checkout experiences and payment reconciliation',
                        ],
                        'benefits' => [
                            '24/7 automated order capture and payment confirmation',
                            'Clear inventory and sales reporting',
                        ],
                        'scope' => [
                            'Catalog & checkout engineering',
                            'Payment gateway & shipping integration',
                            'Admin order & inventory dashboard',
                        ],
                        'pricing_method' => 'quotation',
                        'currency' => 'NGN',
                        'estimated_duration' => '4–10 weeks',
                        'is_featured' => false,
                    ],
                ],
            ],
            [
                'name' => 'Software Maintenance and Technical Support',
                'slug' => 'software-maintenance-technical-support',
                'description' => 'Continuous software maintenance, security updates, application monitoring, backups, bug fixes, and upgrades.',
                'icon' => 'ShieldCheck',
                'sort_order' => 3,
                'services' => [
                    [
                        'name' => 'Continuous Application Maintenance & Care',
                        'slug' => 'continuous-application-maintenance',
                        'short_description' => 'Structured ongoing care keeping your business software secure, backed up, fast, and dependable.',
                        'description' => 'Technology is not a one-time delivery. Our maintenance retainers provide proactive monitoring, routine updates, verified backups, and priority engineering support.',
                        'business_problems' => [
                            'Critical systems left unmaintained after initial launch',
                            'Security vulnerabilities, unexpected downtime, or unverified backups',
                            'Slow response times when urgent bugs or operational issues arise',
                        ],
                        'benefits' => [
                            'Predictable monthly or annual support coverage with clear SLAs',
                            'Proactive security patches, uptime monitoring, and backup verification',
                            'Continuous improvements as your business requirements evolve',
                        ],
                        'scope' => [
                            'Scheduled framework & dependency security updates',
                            'Automated off-site database & file backups with restore checks',
                            'Application health monitoring & bug resolution',
                            'Monthly maintenance & performance summary',
                        ],
                        'pricing_method' => 'monthly',
                        'default_price' => '150000.00',
                        'usd_price' => '250.00',
                        'currency' => 'NGN',
                        'estimated_duration' => 'Ongoing Retainer',
                        'is_featured' => true,
                    ],
                ],
            ],
            [
                'name' => 'Cybersecurity and IT Consulting',
                'slug' => 'cybersecurity-it-consulting',
                'description' => 'Security assessments, vulnerability management, data protection, cloud solutions, and technology strategy.',
                'icon' => 'Lock',
                'sort_order' => 4,
                'services' => [
                    [
                        'name' => 'Cybersecurity Assessment & Technology Strategy',
                        'slug' => 'cybersecurity-assessment-consulting',
                        'short_description' => 'Identify vulnerabilities, protect critical business data, and align IT investments with business goals.',
                        'description' => 'Practical security audits, cloud architecture reviews, backup/recovery planning, and executive technology advisory.',
                        'business_problems' => [
                            'Uncertainty about exposure to data breaches or ransomware',
                            'Unstructured cloud spending and unclear technology roadmap',
                        ],
                        'benefits' => [
                            'Actionable risk remediation plan prioritized by business impact',
                            'Stronger access controls, encryption, and disaster recovery readiness',
                        ],
                        'scope' => [
                            'Application & infrastructure security review',
                            'Backup, disaster recovery & access control audit',
                            'Executive findings report & remediation roadmap',
                        ],
                        'pricing_method' => 'hourly',
                        'default_price' => '50000.00',
                        'usd_price' => '75.00',
                        'currency' => 'NGN',
                        'estimated_duration' => '1–3 weeks',
                        'is_featured' => true,
                    ],
                ],
            ],
            [
                'name' => 'IT Infrastructure and Equipment',
                'slug' => 'it-infrastructure-equipment',
                'description' => 'Hardware supply, networking, software licensing, infrastructure deployment, installation, and configuration.',
                'icon' => 'Server',
                'sort_order' => 5,
                'services' => [
                    [
                        'name' => 'Network, Server & Hardware Deployment',
                        'slug' => 'network-server-hardware-deployment',
                        'short_description' => 'Reliable office networking, server setup, licensed software procurement, and hardware supply.',
                        'description' => 'End-to-end procurement, installation, and configuration of business-grade networking, servers, workstations, and licensed software.',
                        'business_problems' => [
                            'Unstable office connectivity and unsecure local networks',
                            'Procuring mismatched hardware or unlicensed software',
                        ],
                        'benefits' => [
                            'Dependable, properly segmented office and server infrastructure',
                            'Genuine licensing and documented network topology',
                        ],
                        'scope' => [
                            'Site assessment & hardware specification',
                            'Procurement, installation & structured cabling/Wi-Fi',
                            'Firewall, backup NAS & workstation configuration',
                        ],
                        'pricing_method' => 'quotation',
                        'currency' => 'NGN',
                        'estimated_duration' => '1–4 weeks',
                        'is_featured' => false,
                    ],
                ],
            ],
            [
                'name' => 'Digital Marketing',
                'slug' => 'digital-marketing',
                'description' => 'Digital marketing strategy, search engine optimization (SEO), social media management, and digital brand development.',
                'icon' => 'TrendingUp',
                'sort_order' => 6,
                'services' => [
                    [
                        'name' => 'Technical SEO & Digital Brand Growth',
                        'slug' => 'technical-seo-digital-growth',
                        'short_description' => 'Improve search visibility, digital credibility, and qualified inbound business enquiries.',
                        'description' => 'Data-driven SEO, content strategy, and digital brand positioning aligned with measurable business enquiries.',
                        'business_problems' => [
                            'Low search engine visibility for core services',
                            'Inconsistent digital presence across web and social channels',
                        ],
                        'benefits' => [
                            'Higher organic search rankings and qualified traffic',
                            'Consistent, professional corporate messaging',
                        ],
                        'scope' => [
                            'Technical SEO audit & on-page optimization',
                            'Content & keyword strategy',
                            'Monthly performance analytics',
                        ],
                        'pricing_method' => 'monthly',
                        'default_price' => '120000.00',
                        'usd_price' => '200.00',
                        'currency' => 'NGN',
                        'estimated_duration' => 'Monthly',
                        'is_featured' => false,
                    ],
                ],
            ],
            [
                'name' => 'IT Training and Innovation',
                'slug' => 'it-training-innovation',
                'description' => 'Professional IT training, organizational capacity building, technical workshops, and R&D.',
                'icon' => 'GraduationCap',
                'sort_order' => 7,
                'services' => [
                    [
                        'name' => 'Corporate IT Training & Capacity Building',
                        'slug' => 'corporate-it-training',
                        'short_description' => 'Practical workshops that equip your team to use, secure, and manage modern digital tools.',
                        'description' => 'Customized technical training programs for corporate staff, IT teams, and institutions covering cybersecurity hygiene, productivity systems, and software engineering.',
                        'business_problems' => [
                            'Low adoption of newly deployed software systems',
                            'Staff vulnerability to phishing and poor security practices',
                        ],
                        'benefits' => [
                            'Higher team productivity and confidence with business tools',
                            'Reduced human-factor cybersecurity incidents',
                        ],
                        'scope' => [
                            'Training needs assessment & curriculum design',
                            'Hands-on workshops (on-site or remote)',
                            'Reference guides & post-training assessment',
                        ],
                        'pricing_method' => 'fixed',
                        'default_price' => '350000.00',
                        'usd_price' => '500.00',
                        'currency' => 'NGN',
                        'estimated_duration' => '2–5 days',
                        'is_featured' => false,
                    ],
                ],
            ],
        ];

        foreach ($categories as $categoryData) {
            $services = $categoryData['services'];
            unset($categoryData['services']);

            $category = ServiceCategory::query()->updateOrCreate(
                ['slug' => $categoryData['slug']],
                $categoryData,
            );

            foreach ($services as $index => $serviceData) {
                Service::query()->updateOrCreate(
                    ['slug' => $serviceData['slug']],
                    [
                        ...$serviceData,
                        'service_category_id' => $category->id,
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ],
                );
            }
        }

        $portfolioItems = [
            [
                'title' => 'Enterprise Operations & Billing Management Platform',
                'slug' => 'enterprise-operations-billing-platform',
                'client_name' => 'Meridian Logistics Group',
                'is_client_confidential' => false,
                'category' => 'Software Engineering',
                'summary' => 'A centralized web-based operations, client billing, and fleet dispatch management platform.',
                'challenge' => 'Manual dispatch spreadsheets and delayed invoicing caused reconciliation gaps and limited management visibility.',
                'solution' => 'Engineered a modular Laravel web platform with role-based access, automated invoice generation, payment tracking, and executive reporting.',
                'technologies' => ['Laravel', 'Vue 3', 'MySQL 8', 'Tailwind CSS'],
                'completion_date' => '2026-06-15',
                'is_featured' => true,
                'status' => 'published',
            ],
            [
                'title' => 'Institutional Portal & Student Records System',
                'slug' => 'institutional-portal-student-records',
                'client_name' => 'Confidential Institution',
                'is_client_confidential' => true,
                'category' => 'Websites & Portals',
                'summary' => 'Public institutional website integrated with a secure administrative portal for admissions and academic records.',
                'challenge' => 'Disconnected public information pages and paper-heavy administrative workflows.',
                'solution' => 'Delivered an accessible public portal backed by a unified records management system with automated notifications and off-site backups.',
                'technologies' => ['Laravel', 'Inertia.js', 'MySQL', 'Docker'],
                'completion_date' => '2026-04-10',
                'is_featured' => true,
                'status' => 'published',
            ],
            [
                'title' => 'Managed Infrastructure & Security Hardening',
                'slug' => 'managed-infrastructure-security-hardening',
                'client_name' => 'Apex Microfinance',
                'is_client_confidential' => false,
                'category' => 'Cybersecurity & Maintenance',
                'summary' => 'Comprehensive security audit, server hardening, automated backup pipeline, and ongoing maintenance retainer.',
                'challenge' => 'Legacy hosting configuration lacked automated backups, monitoring, and strict access controls.',
                'solution' => 'Implemented encrypted automated backups, 24/7 uptime monitoring, SSL/firewall hardening, and a Professional Care maintenance SLA.',
                'technologies' => ['Linux', 'Nginx', 'MySQL', 'Automated Backups'],
                'completion_date' => '2026-08-20',
                'is_featured' => true,
                'status' => 'published',
            ],
        ];

        foreach ($portfolioItems as $item) {
            PortfolioProject::query()->updateOrCreate(
                ['slug' => $item['slug']],
                $item,
            );
        }

        $authorId = User::query()->value('id');

        $posts = [
            [
                'author_id' => $authorId,
                'title' => 'Why Software Maintenance Matters More Than Launch Day',
                'slug' => 'why-software-maintenance-matters-more-than-launch-day',
                'category' => 'Software Engineering',
                'tags' => ['Maintenance', 'Reliability', 'Security'],
                'excerpt' => 'Deploying an application is only the beginning. Long-term reliability depends on structured updates, backups, and proactive monitoring.',
                'content' => "Many organizations treat software delivery as a one-time transaction. Once the application goes live, attention shifts elsewhere—until a security vulnerability, dependency conflict, or server failure disrupts operations.\n\nAt YUM IT Solutions, we distinguish between building software and taking responsibility for its long-term operation. Structured maintenance ensures your systems remain secure, fast, backed up, and aligned with evolving business needs.",
                'is_featured' => true,
                'status' => 'published',
                'published_at' => now()->subDays(14),
                'meta_title' => 'Why Software Maintenance Matters More Than Launch Day | YUM IT Solutions',
                'meta_description' => 'Learn why continuous software maintenance, security updates, and verified backups protect your business investment.',
            ],
            [
                'author_id' => $authorId,
                'title' => 'Practical Cybersecurity Foundations for Growing Businesses',
                'slug' => 'practical-cybersecurity-foundations-for-growing-businesses',
                'category' => 'Cybersecurity',
                'tags' => ['Cybersecurity', 'Backups', 'Access Control'],
                'excerpt' => 'Strong security does not start with expensive tools—it starts with access control, tested backups, and disciplined engineering.',
                'content' => "Growing businesses often assume cybersecurity is only for large enterprises. In reality, small and mid-sized organizations are frequent targets because critical controls are overlooked.\n\nStart with role-based access control, multi-factor authentication, regular security updates, encrypted off-site backups with periodic restore tests, and staff security awareness.",
                'is_featured' => true,
                'status' => 'published',
                'published_at' => now()->subDays(7),
                'meta_title' => 'Practical Cybersecurity Foundations for Growing Businesses | YUM IT Solutions',
                'meta_description' => 'Essential cybersecurity practices every growing business should implement to protect digital assets.',
            ],
        ];

        foreach ($posts as $post) {
            BlogPost::query()->updateOrCreate(
                ['slug' => $post['slug']],
                $post,
            );
        }

        $testimonials = [
            [
                'client_name' => 'Ibrahim Musa',
                'company_name' => 'Meridian Logistics Group',
                'role' => 'Operations Director',
                'quote' => 'YUM IT Solutions transformed our fragmented spreadsheets into a reliable operations platform—and their ongoing maintenance support keeps everything running smoothly.',
                'rating' => 5,
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'client_name' => 'Chidinma Okafor',
                'company_name' => 'Apex Microfinance',
                'role' => 'Head of IT',
                'quote' => 'Their engineering discipline, transparent communication, and proactive security reviews make them a true long-term technology partner.',
                'rating' => 5,
                'is_featured' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($testimonials as $testimonial) {
            Testimonial::query()->updateOrCreate(
                [
                    'client_name' => $testimonial['client_name'],
                    'company_name' => $testimonial['company_name'],
                ],
                $testimonial,
            );
        }
    }
}
