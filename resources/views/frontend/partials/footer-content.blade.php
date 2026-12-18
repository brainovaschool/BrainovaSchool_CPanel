
    <!-- FOOTER::START  -->
    <footer class="home_three_footer">
        <div class="main_footer_wrap">
            <div class="container">
                 <div class="row">
                    <div class="col-xl-4 col-lg-4 col-md-6">
                        <div class="footer_widget">
                            <div class="footer_logo">
                                <a href="#">
                                    <img height="60" src="{{ @globalAsset(setting('light_logo'), '154X38.webp') }}" alt="Brainova School">
                                </a>
                            </div>
                            {{-- Website fix list v2, T9. English only; this paragraph has no
                                 separate Urdu string anywhere in the app (it's plain hardcoded
                                 text, not routed through ___()), so there's no existing Urdu
                                 version to keep in sync - TODO for the founder if an Urdu
                                 translation of this line is wanted. --}}
                            <p class="description_text">Brainova is an online school from Pre-K to A Levels: Pakistani (Matric, Intermediate), Cambridge (O/A Levels) and Pearson Edexcel. A free assessment finds your child's weak topics, then tuition support fills the gaps.</p>
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-6">
                        <div class="footer_widget">
                            <div class="footer_title">
                                <h3>{{ ___('frontend.Menus') }}</h3>
                            </div>
                            <ul class="footer_links">
                                <li><a href="{{ route('frontend.home') }}">{{ ___('frontend.Home') }}</a></li>
                                <li><a href="{{ route('frontend.about') }}">{{ ___('frontend.About') }}</a></li>
                                <li><a href="{{ route('frontend.our-approach') }}">Our Approach</a></li>
                                <li><a href="{{ route('frontend.news') }}">{{ ___('frontend.News') }}</a></li>
                                <li><a href="{{ route('frontend.events') }}">{{ ___('frontend.Events') }}</a></li>
                                <li><a href="{{ route('frontend.courses') }}">{{ ___('frontend.Courses') }}</a></li>
                                <li><a href="{{ route('frontend.result') }}">{{ ___('frontend.Result') }}</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-xl-2 col-lg-2 col-md-6">
                        <div class="footer_widget">
                            <div class="footer_title">
                                <h3>{{ ___('frontend.Pages') }}</h3>
                            </div>
                            <ul class="footer_links">
                                @foreach ($footer_pages as $page)
                                    <li><a href="{{ route('frontend.page',$page->slug) }}">{{ @$page->defaultTranslate->name }}</a></li>
                                @endforeach

                            </ul>
                        </div>
                    </div>

                    <div class="col-xl-4 col-lg-4  col-md-6">
                        <div class="footer_widget">
                            <div class="footer_title">
                                <h3>{{ ___('frontend.subscribe_to_newsletter') }}</h3>
                            </div>
                            <p class="subscribe_text">{{ ___('frontend.join_us_and_get_weekly_inspiration') }}</p>
                            <div class="subcribe-form mb_20 theme_mailChimp2">
                                <form action="" method="get" class="subscription relative">
                                    <input name="email" class="email form-control" placeholder="{{ ___('frontend.type_email_address') }}" onfocus="this.placeholder = ''" onblur="this.placeholder = 'Type email address…'" required="" type="email">
                                    {{-- H10: honeypot — invisible to people, bots fill it in and get silently rejected server-side --}}
                                    <input type="text" name="website" class="website" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;width:1px;height:1px;opacity:0;">
                                    <button type="submit" class="submit-btn">{{ ___('frontend.Subscribe') }}</button>
                                </form>
                            </div>
                            <div class="social__Links">
                                @foreach ($sections['social_links']->data ?? [] as $item)
                                    <a target="_blank" href="{{ $item['link'] }}"><i class="{{ $item['icon'] }}"></i></a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="copyright_area p-0">
            <div class="container">
                <div class="footer_border m-0"></div>
                <div class="row">
                    <div class="col-md-12">
                        <div class="copy_right_text d-flex align-items-center gap_20 flex-wrap justify-content-center">
                            <p>© 2026 Brainova School. All rights reserved.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </footer>
    <!-- FOOTER::END  -->
