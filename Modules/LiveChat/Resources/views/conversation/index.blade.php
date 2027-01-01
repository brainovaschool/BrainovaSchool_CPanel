@extends('backend.master')
@section('title', @$data['title'])
@push('css')
    <link rel="stylesheet" href="{{ route('livechat.asset.css') }}">
@endpush
@section('content')

    <!-- Chat box Area two s t a r t-->
    <div class="chat-box-area card card-body">
        <div class="row">
            <div class="col-xxl-3 col-xl-4 col-lg-6 col-md-5 col-sm-5">
                <!-- Chat left side-bar -->
                <div class="chat-left-sidebar">
                    <!-- Admin Profile -->
                    <div class="chat-admin">
                        <!-- Profile -->
                        <div class="profile-wrap">
                            <div class="user-img" aria-hidden="true"></div>
                            <div class="user-chat-caption">
                                <h5 class="user-name">{{ auth()->user()->name }}</h5>
                                <p class="chat-status">{{ ___('live_chat.Active') }}</p>
                            </div>
                        </div>
                    </div>
                    <!-- My Listings -->
                    <div class="chat-list-wrapper ">
                        <div class="search-chat mb-20">
                            <input class="form-control ot-input" type="text" id="chat_search"
                                onkeyup="searchConversation()" placeholder="{{ ___('live_chat.Search') }}">
                        </div>
                        <strong>Conversations</strong>
                        <div class="chat-list" id="conversationList">

                        </div>
                    </div>

                </div>
            </div>
            <div class="col-xxl-9 col-xl-8 col-lg-6 col-md-7 col-sm-7">
                <div class="chat-body text-center">
                    <div class="d-flex justify-content-center align-items-center">
                        <div class="login-image ">
                            <img src="{{ global_asset('images/brainova-live-chat-logo.png') }}" alt="Brainova" class="img-fluid" style="max-width: 280px;">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- End-of Chat Box Area -->

@endsection

@push('script')
    <script>
        $(document).ready(function() {
            getConversationList();
        });

        function searchConversation() {
            let query = $('#chat_search').val();
            getConversationList(query);
        }

        function getConversationList(query) {
            $.ajax({
                url: "{{ route('admin.livechat.conversation_list') }}",
                type: 'GET',
                data: {
                    search: query
                },
                success: function(response) {
                    $('#conversationList').html(response.data.html);
                },
                error: function(err) {
                    console.log(err);
                }
            });
        }
    </script>
@endpush
