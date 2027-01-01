<div class="left-side-menu">
    <div class="media user-profile mt-2 mb-2">
        <span class="avatar-sm rounded-circle bg-primary text-white text-center font-weight-bold mr-2 pt-2">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>
        <span class="avatar-xs rounded-circle bg-primary text-white text-center font-weight-bold mr-2">{{ str(auth()->user()->name)->substr(0, 1)->upper() }}</span>

        <div class="media-body">
            <h6 class="pro-user-name mt-0 mb-0">{{ auth()->user()->name }}</h6>
            <span class="pro-user-desc">Administrator</span>
        </div>
        <div class="dropdown align-self-center profile-dropdown-menu">
            <a class="dropdown-toggle mr-0" data-toggle="dropdown" href="#" role="button" aria-haspopup="false"
                aria-expanded="false" aria-label="Account menu">
                <span data-feather="chevron-down"></span>
            </a>
            <div class="dropdown-menu profile-dropdown">
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item notify-item">
                        <i data-feather="log-out" class="icon-dual icon-xs mr-2"></i>
                        <span>Logout</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
    <div class="sidebar-content">
        <div id="sidebar-menu" class="slimscroll-menu">
            <ul class="metismenu" id="menu-bar">
                <li class="menu-title">Navigation</li>
                <li>
                    <a href="{{ route('admin.dashboard') }}">
                        <i data-feather="home"></i>
                        <span> Dashboard </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.youtube.index') }}">
                        <i data-feather="youtube"></i>
                        <span> YouTube Import </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.channels.index') }}">
                        <i data-feather="tv"></i>
                        <span> Channels </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.videos.index') }}">
                        <i data-feather="video"></i>
                        <span> Videos </span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('admin.categories.index') }}">
                        <i data-feather="grid"></i>
                        <span> Categories </span>
                    </a>
                </li>
                <li>
                    <a href="javascript: void(0);">
                        <i data-feather="book-open"></i>
                        <span> Quran </span>
                        <span class="menu-arrow"></span>
                    </a>
                    <ul class="nav-second-level" aria-expanded="false">
                        <li><a href="{{ route('admin.quran.surahs.index') }}">Surah List</a></li>
                        <li><a href="{{ route('admin.quran.paras') }}">Para (Juz)</a></li>
                        <li><a href="{{ route('admin.quran.ayahs.index') }}">Ayah Search</a></li>
                    </ul>
                </li>
            </ul>
        </div>
        <div class="clearfix"></div>
    </div>
</div>
