<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PagesTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('pages')->truncate();

        $pages = [
            [
                'title' => 'About Us',
                'slug' => 'about-us',
                'content' => '
                    <div class="row align-items-center mb-5">
                        <div class="col-lg-6">
                            <h2 class="display-5 fw-bold text-primary mb-3">Empowering Education Globally</h2>
                            <p class="lead text-muted">We are on a mission to simplify school management with cutting-edge technology.</p>
                            <p>ProjectWorlds School ERP is designed to streamline administrative tasks, enhance communication between teachers and parents, and provide insightful analytics to drive student success.</p>
                            <p>Founded in 2024, we now serve over 500 institutions across the globe, helping them focus on what matters most: <b>Education.</b></p>
                        </div>
                        <div class="col-lg-6">
                            <img src="https://images.unsplash.com/photo-1523240795612-9a054b0db644?ixlib=rb-1.2.1&auto=format&fit=crop&w=800&q=80" alt="About Us" class="img-fluid rounded-4 shadow-lg hover-lift">
                        </div>
                    </div>

                    <div class="py-5 bg-light rounded-4 px-4 mb-5">
                        <div class="text-center mb-5">
                            <h3 class="fw-bold">Our Core Values</h3>
                            <p class="text-muted">The principles that guide every feature we build.</p>
                        </div>
                        <div class="row g-4">
                            <div class="col-md-4 text-center">
                                <div class="mb-3 text-primary"><i class="fas fa-star fa-3x"></i></div>
                                <h5>Excellence</h5>
                                <p class="small text-muted">We strive for pixel-perfect design and flawless functionality in every module.</p>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="mb-3 text-success"><i class="fas fa-lightbulb fa-3x"></i></div>
                                <h5>Innovation</h5>
                                <p class="small text-muted">Constantly evolving with AI and automation to stay ahead of the curve.</p>
                            </div>
                            <div class="col-md-4 text-center">
                                <div class="mb-3 text-info"><i class="fas fa-shield-alt fa-3x"></i></div>
                                <h5>Integrity</h5>
                                <p class="small text-muted">Your data security and privacy are our top priorities, always.</p>
                            </div>
                        </div>
                    </div>
                ',
                'is_published' => 1,
                'seo_title' => 'About Us - Our Mission & Vision',
                'seo_description' => 'Learn more about the team and mission behind ProjectWorlds.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'content' => '
                    <div class="card border-0 shadow-sm">
                        <div class="card-body p-5">
                            <h6 class="text-uppercase text-primary fw-bold mb-3">Legal</h6>
                            <h1 class="mb-4">Privacy Policy</h1>
                            <p class="text-muted mb-5">Last updated: January 27, 2026</p>

                            <h4 class="fw-bold mt-4">1. Information We Collect</h4>
                            <p>We respect your privacy. This policy outlines how we handle your personal data when you use our school management platform.</p>
                            <ul>
                                <li><b>Personal Identification:</b> Name, email address, phone number.</li>
                                <li><b>School Data:</b> Student records, attendance, grades (encrypted).</li>
                                <li><b>Usage Data:</b> Browser type, login times, and interactions with the app.</li>
                            </ul>

                            <h4 class="fw-bold mt-4">2. How We Use Your Data</h4>
                            <p>We use the collected data for the following purposes:</p>
                            <ul>
                                <li>To provide and maintain our Service.</li>
                                <li>To notify you about changes to our Service.</li>
                                <li>To provide customer support and troubleshooting.</li>
                                <li>To monitor the usage of the Service to detect and fix issues.</li>
                            </ul>

                            <div class="alert alert-info mt-4">
                                <i class="fas fa-lock me-2"></i> <b>Security Note:</b> All sensitive student data is encrypted at rest and in transit.
                            </div>
                        </div>
                    </div>
                ',
                'is_published' => 1,
                'seo_title' => 'Privacy Policy - Legal',
                'seo_description' => 'Our commitment to protecting your data and privacy.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Contact Us',
                'slug' => 'contact-us',
                'content' => '
                    <div class="row g-5">
                        <div class="col-lg-5">
                            <div class="card h-100 bg-primary text-white border-0 shadow-lg">
                                <div class="card-body p-5 d-flex flex-column justify-content-center">
                                    <h2 class="fw-bold mb-4">Let\'s discuss your project</h2>
                                    <p class="mb-5 opacity-75">Whether you have a question about features, trials, pricing, or need a demo, our team is ready to answer all your questions.</p>
                                    
                                    <div class="d-flex mb-4 align-items-center">
                                        <div class="me-3"><i class="fas fa-map-marker-alt fa-lg"></i></div>
                                        <div>
                                            <h6 class="mb-0 fw-bold">Headquarters</h6>
                                            <p class="mb-0 opacity-75 small">123 Innovation Blvd, Tech Park, San Francisco</p>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex mb-4 align-items-center">
                                        <div class="me-3"><i class="fas fa-envelope fa-lg"></i></div>
                                        <div>
                                            <h6 class="mb-0 fw-bold">Email Us</h6>
                                            <p class="mb-0 opacity-75 small">hello@schoolerp.com</p>
                                        </div>
                                    </div>

                                    <div class="d-flex align-items-center">
                                        <div class="me-3"><i class="fas fa-phone-alt fa-lg"></i></div>
                                        <div>
                                            <h6 class="mb-0 fw-bold">Call Us</h6>
                                            <p class="mb-0 opacity-75 small">+1 (555) 123-4567</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-7">
                            <div class="p-4">
                                <h3 class="fw-bold mb-2">Send us a message</h3>
                                <p class="text-muted mb-4">We usually reply within 24 hours.</p>
                                
                                <form>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Full Name</label>
                                            <input type="text" class="form-control bg-light border-0 py-3 px-4" placeholder="John Doe">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Email Address</label>
                                            <input type="email" class="form-control bg-light border-0 py-3 px-4" placeholder="john@example.com">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Subject</label>
                                            <input type="text" class="form-control bg-light border-0 py-3 px-4" placeholder="How can we help?">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Message</label>
                                            <textarea class="form-control bg-light border-0 py-3 px-4" rows="5" placeholder="Tell us more..."></textarea>
                                        </div>
                                        <div class="col-12 mt-4">
                                            <button type="button" class="btn btn-dark btn-lg px-5 rounded-pill w-100">Send Message</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                ',
                'is_published' => 1,
                'seo_title' => 'Contact Us - Get Support',
                'seo_description' => 'Reach out to our sales and support team.',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ];

        foreach ($pages as $page) {
            // Check if exists to avoid duplicates if run multiple times without truncate
            if(DB::table('pages')->where('slug', $page['slug'])->doesntExist()){
                 DB::table('pages')->insert($page);
            } else {
                 DB::table('pages')->where('slug', $page['slug'])->update($page);
            }
        }
    }
}
