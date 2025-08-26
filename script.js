// script.js
console.clear();

/* ---------------------------------- */
/* Helper: Run an event only once */
function once(el, event, fn, opts) {
    var onceFn = function(e) {
        el.removeEventListener(event, onceFn);
        fn.apply(this, arguments);
    };
    el.addEventListener(event, onceFn, opts);
    return onceFn;
}

/* ---------------------------------- */
/* Initialize GSAP ScrollTrigger */
gsap.registerPlugin(ScrollTrigger);

document.addEventListener("DOMContentLoaded", function() {

    // Select all videos with data attributes for URL and class
    const videos = document.querySelectorAll("[data-gsap-video]");

    videos.forEach(video => {
        const url = video.getAttribute("data-video-url");
        const targetClass = video.getAttribute("data-video-class");
        const sections = document.querySelectorAll(`.${targetClass}`);

        sections.forEach(section => {
            let vid = document.createElement('video');
            vid.src = url;
            vid.className = "video-background";
            vid.muted = true;
            vid.playsInline = true;
            vid.style.position = 'fixed';
            vid.style.top = '0';
            vid.style.left = '0';
            vid.style.width = '100%';
            vid.style.height = '100%';
            vid.style.objectFit = 'cover';
            vid.style.zIndex = '-1';
            vid.style.pointerEvents = 'none';
            document.body.prepend(vid);

            // iOS "play once" fix
            once(document.documentElement, "touchstart", function() {
                vid.play();
                vid.pause();
            });

            // Scroll-controlled frame-by-frame
            once(vid, "loadedmetadata", () => {
                let tl = gsap.timeline({
                    scrollTrigger: {
                        trigger: section,
                        start: "top top",
                        end: "bottom bottom",
                        scrub: true
                    }
                });
                tl.fromTo(vid, { currentTime: 0 }, { currentTime: vid.duration || 1 });
            });

            // Prefetch for smoother playback
            setTimeout(function() {
                if(window.fetch){
                    fetch(url)
                    .then(resp => resp.blob())
                    .then(blob => {
                        const blobURL = URL.createObjectURL(blob);
                        const t = vid.currentTime;
                        vid.src = blobURL;
                        vid.currentTime = t + 0.01;
                    });
                }
            }, 1000);
        });
    });

});
