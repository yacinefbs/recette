        <!-- Header Start  -->
        <div class="section header-section header-section-4">
            <div id="header" class="header-bottom-section">
                <div class="container">
                    <div class="header-wrap">
                        <div class="header-logo">
                            <a href="{{ url('/') }}"><img src="{{ asset('assets/images/logo.svg') }}" alt="{{ config('app.name') }} logo" width="200" height="44"></a>
                        </div>

                        <div class="header-right">
                            <div class="header-menu d-none d-lg-block">
                                <div class="main-menu">
                                    <nav id="mobile-menu" aria-label="Main navigation">
                                        <ul>
                                            <li class="{{ request()->is('/') ? 'active-menu' : '' }}"><a href="{{ url('/') }}">Home</a></li>
                                            <li class="has-dropdown {{ request()->is('tools/file-converter', 'tools/cooking-converter', 'tools/cooking-timer', 'tools/air-fryer-calculator', 'tools/baking-calculator', 'tools/nutrition-calculator', 'tools/pantry-inventory', 'what-can-i-cook', 'tools/ingredient-substitution', 'ingredient-substitutes/*') ? 'active-menu' : '' }}"><a href="{{ url('/#service-categories') }}">Tools</a>
                                                <ul class="sub-menu">
                                                    <li><a href="{{ route('tools.file-converter') }}">File Converter</a></li>
                                                    <li><a href="{{ route('tools.converter') }}">Cooking Converter</a></li>
                                                    <li><a href="{{ route('tools.cooking-timer') }}">Cooking Timer</a></li>
                                                    <li><a href="{{ route('tools.air-fryer-calculator') }}">Air Fryer Calculator</a></li>
                                                    <li><a href="{{ route('tools.baking-calculator') }}">Baking Calculator</a></li>
                                                    <li><a href="{{ route('tools.pantry-inventory') }}">Pantry Inventory</a></li>
                                                    <li><a href="{{ route('tools.nutrition-calculator') }}">Nutrition Calculator</a></li>
                                                    <li><a href="{{ route('tools.what') }}">What Can I Cook?</a></li>
                                                    <li><a href="{{ route('tools.ingredient-substitution') }}">Ingredient Substitutions</a></li>
                                                </ul>
                                            </li>
                                            <li class="has-dropdown {{ request()->is('tools/electricity*', 'tools/fuel*', 'tools/recipe-cost-calculator', 'tools/working-days-calculator', 'tools/carbon-footprint-calculator', 'tools/car-carbon-calculator', 'tools/flight-carbon-calculator', 'tools/electricity-carbon-calculator', 'tools/household-carbon-calculator', 'tools/personal-carbon-footprint') ? 'active-menu' : '' }}"><a href="{{ url('/#calculators') }}">Calculators</a>
                                                <ul class="sub-menu">
                                                    <li><a href="{{ route('tools.electricity.calculator') }}">Electricity Cost Calculator</a></li>
                                                    <li><a href="{{ route('tools.fuel.calculator') }}">Fuel Cost Calculator</a></li>
                                                    <li><a href="{{ route('tools.working-days-calculator') }}">Working Days Calculator</a></li>
                                                    <li><a href="{{ route('tools.carbon-footprint-calculator') }}">Carbon Footprint Calculator</a></li>
                                                    <li><a href="{{ route('tools.recipe-cost-calculator') }}">Recipe Cost Calculator</a></li>
                                                </ul>
                                            </li>
                                            <li class="{{ request()->is('car-ownership*') ? 'active-menu' : '' }}"><a href="{{ route('car-ownership.landing') }}">Car Ownership</a></li>
                                            <li class="{{ request()->is('home-maintenance*') ? 'active-menu' : '' }}"><a href="{{ route('home-maintenance.landing') }}">Home Maintenance</a></li>
                                            <li class="has-dropdown {{ request()->is('recipes*', 'category/*', 'weekly-meal-planner', 'cooking-tips*') ? 'active-menu' : '' }}"><a href="{{ route('recipes.index') }}">Cooking &amp; Recipes</a>
                                                <ul class="sub-menu">
                                                    <li><a href="{{ route('recipes.index') }}">Browse recipes</a></li>
                                                    <li><a href="{{ route('meal-planner.index') }}">Weekly Meal Planner</a></li>
                                                    <li><a href="{{ route('cooking-tips.index') }}">Cooking Tips &amp; Guides</a></li>
                                                    @foreach (\App\Support\Categories::all() as $c)
                                                        <li><a href="{{ route('categories.show', $c['slug']) }}">{{ $c['label'] }}</a></li>
                                                    @endforeach
                                                </ul>
                                            </li>
                                            <li class="has-dropdown {{ request()->is('about', 'contact') ? 'active-menu' : '' }}"><a href="{{ url('/#more-tools') }}">Resources</a>
                                                <ul class="sub-menu">
                                                    <li><a href="{{ url('/#more-tools') }}">Tools &amp; resources</a></li>
                                                    <li><a href="{{ route('pages.show', 'about') }}">About</a></li>
                                                    <li><a href="{{ route('pages.show', 'contact') }}">Contact</a></li>
                                                </ul>
                                            </li>
                                        </ul>
                                    </nav>
                                </div>
                            </div>
                            <div class="header-meta">
                                <div class="header-search">
                                    <a class="search-btn" href="{{ url('/#home-search') }}" aria-label="Search TopicTrail"><i class="flaticon-loupe"></i></a>
                                    <div class="search-wrap">
                                        <div class="search-inner">
                                            <i id="search-close" class="flaticon-close search-close"></i>
                                            <div class="search-cell">
                                                <form action="{{ url('/') }}" method="GET" role="search">
                                                    <div class="search-field-holder">
                                                        <input class="main-search-input" type="search" name="q" placeholder="Search tools, calculators and resources..." aria-label="Search tools, calculators, recipes and resources">
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="side-menu-icon d-lg-none">
                                    <a href="javascript:void(0)" class="info-toggle-btn f-right sidebar-toggle-btn" aria-label="Menu">
                                        <span></span>
                                        <span></span>
                                        <span></span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Header End -->

        <!-- sidebar area start -->
        <div class="sidebar__area">
            <div class="sidebar__wrapper">
                <div class="sidebar__close">
                    <button class="sidebar__close-btn" id="sidebar__close-btn" aria-label="Close menu">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="sidebar__content">
                    <div class="sidebar__logo">
                        <a href="{{ url('/') }}">
                            <img src="{{ asset('assets/images/logo.svg') }}" alt="{{ config('app.name') }} logo" width="160" height="35">
                        </a>
                    </div>
                    <div class="sidebar__search">
                        <form action="{{ url('/') }}" method="GET" role="search">
                            <input type="search" name="q" placeholder="Search tools, calculators and resources..." aria-label="Search tools, calculators, recipes and resources">
                            <button type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
                        </form>
                    </div>
                    <div class="mobile-menu fix"></div>
                    <div class="sidebar__text d-none d-lg-block">
                        <p>{{ config('app.name') }} brings together free online tools, practical resources and easy, step-by-step recipes.</p>
                    </div>
                    @if (config('app.contact_email'))
                        <div class="sidebar__contact">
                            <h4>Contact</h4>
                            <ul>
                                <li class="d-flex align-items-center">
                                    <div class="sidebar__contact-icon mr-15"><i class="fas fa-envelope"></i></div>
                                    <div class="sidebar__contact-text">
                                        <a href="mailto:{{ config('app.contact_email') }}">{{ config('app.contact_email') }}</a>
                                    </div>
                                </li>
                            </ul>
                        </div>
                    @endif
                    @include('partials.social-links', ['wrapClass' => 'sidebar__social'])
                </div>
            </div>
        </div>
        <!-- sidebar area end -->
