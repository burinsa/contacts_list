(function(window){
    'use strict';

    if (window.JCContactsElement) {
        return;
    }

    window.JCContactsElement = function(arParams)
    {

        ymaps.ready(init);
        function init () {
            var myMap = new ymaps.Map("map", {
                center: [55.6938,37.6001],
                zoom: 10,
                controls: ['zoomControl']
            });
            var myGeoObjects = [];
             let mapItems = arParams.ITEMS;
             let baloonMarker = arParams.ICON_BALOON ? arParams.ICON_BALOON : '/local/templates/eshop_bootstrap_v4/images/marker.svg';


            for (let i = 0; i < mapItems.length; i++) {
                myGeoObjects[i] = new ymaps.Placemark([Number(mapItems[i].COORDINATES.VALUE[0]), Number(mapItems[i].COORDINATES.VALUE[1])],{
                    clusterCaption: 'Заголовок',
                    balloonContentBody: arParams.SHOW_INFO_TO_MAP ? '<h3>' + mapItems[i].NAME +'</h3><p>' + mapItems[i].ADDRESS.VALUE + '</p>' : '',
                },{
                    iconLayout: 'default#image',
                    iconImageHref: baloonMarker,
                    iconImageSize: [33, 46],
                    iconImageOffset: [-9, -42]
                });
            }
            var clusterIcons=[{
                href:'/local/templates/eshop_bootstrap_v4/images/marker.svg',
                size:[31,40],
                offset:[0,0]
            }];
            var clusterer = new ymaps.Clusterer({
                clusterDisableClickZoom: false,
                clusterOpenBalloonOnClick: false,
                clusterBalloonContentLayout: 'cluster#balloonCarousel',
                clusterBalloonPanelMaxMapArea: 0,
                clusterBalloonContentLayoutWidth: 300,
                clusterBalloonContentLayoutHeight: 200,
                clusterBalloonPagerSize: 5
            });

            clusterer.add(myGeoObjects);
            myMap.geoObjects.add(clusterer);

            $(document).on('click', '.jsMapItem', function(){
                myMap.setCenter([$(this).attr('data-lat'), $(this).attr('data-ling')])
                $('.jsSidebar, .overlay').removeClass('active');
            })
        }
    };
})(window);